<?php

namespace App\Payments\Application\UseCase;

use App\Enum\RefundStatus;
use App\Payments\Domain\Payment\StripeConnectGatewayInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use Psr\Log\LoggerInterface;
use App\Orders\Domain\Entity\Order;
use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Entity\SellerPayment;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class ExecuteStripeRefund
{
    public function __construct(
        private RefundRepositoryInterface $refundRepository,
        private StripeConnectGatewayInterface $stripeGateway,
        private LoggerInterface $logger,
        private EntityManagerInterface $em,
    ) {
    }
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    private function updateIfTokenMatches(
        int $id,
        string $token,
        callable $callback
    ): void {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();

        try {
            $refund = $this->em->find(Refund::class, $id);

            if (!$refund) {
                throw new \RuntimeException('Remboursement introuvable.');
            }

            $this->em->refresh($refund, LockMode::PESSIMISTIC_WRITE);

            $currentToken = $refund->getProcessingToken();

            if (
                !$currentToken
                || !hash_equals($currentToken, $token)
            ) {
                throw new \RuntimeException(
                    'Ce traitement ne possède plus la réservation du remboursement.'
                );
            }

            $callback($refund);

            $this->em->flush();
            $connection->commit();

        } catch (\Throwable $e) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $e;
        }
    }

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    private function processReservedRefund(
        int $id,
        Refund $refund,
        string $paymentIntentId,
        int $sellerAmount,
        ?string $transferId,
        string $processingToken
    ): void {
    try {

        $totalAmount = (int) $refund->getTotalRefundAmount();

        // 11. Récupération ou création du remboursement acheteur

        if ($refund->getStripeRefundId()) {

            $stripeRefund = $this->stripeGateway->retrieveRefund(
                $refund->getStripeRefundId()
            );

        } else {

            $stripeRefund = $this->stripeGateway->createRefund(
                $paymentIntentId,
                $totalAmount,
                'refund_' . $id . '_customer_v1'
            );

            $this->updateIfTokenMatches($id, $processingToken, function (Refund $refund) use ($stripeRefund) {
            $refund->setStripeRefundId($stripeRefund['id']);
    });
        }

        // 12. Vérification du statut Stripe

        switch ($stripeRefund['status']) {

            case 'succeeded':
                break;

            case 'failed':
            case 'canceled':

                $this->updateIfTokenMatches($id, $processingToken, function (Refund $refund) {
                    $refund->setStatus(RefundStatus::FAILED);

                    $refund->setProcessedAt(new \DateTimeImmutable(
                        'now',
                        new \DateTimeZone('Europe/Paris')
                    ));

                    $refund->setProcessingToken(null);
                    $refund->setProcessingStartedAt(null);
                });

                return;

            case 'pending':
            case 'requires_action':

                $this->updateIfTokenMatches($id, $processingToken, function (Refund $refund) {
                    $refund->setStatus(RefundStatus::PROCESSING);
                    $refund->setProcessingToken(null);
                    $refund->setProcessingStartedAt(null);
                });

                $this->logger->info(
                    'Remboursement Stripe toujours en attente.',
                    [
                        'refundId' => $id,
                        'stripeRefundId' => $stripeRefund['id'],
                    ]
                );

                return;

            default:

                throw new \RuntimeException(
                    'Statut Stripe de remboursement inconnu : '
                    . $stripeRefund['status']
                );
        }

        // 13. Annulation du transfert vendeur si nécessaire

        if (
            $sellerAmount > 0
            && $transferId
            && !$refund->getStripeTransferReversalId()
        ) {

            $reversalId = $this->stripeGateway->reverseTransfer(
                $transferId,
                $sellerAmount,
                'refund_' . $id . '_seller_reversal_v1'
            );

            $this->updateIfTokenMatches($id, $processingToken, function (Refund $refund) use ($reversalId) {
            $refund->setStripeTransferReversalId($reversalId);
            });
        }

        // 14. Remboursement global terminé

        $this->updateIfTokenMatches($id, $processingToken, function (Refund $refund) {
            $refund->setStatus(RefundStatus::SUCCEEDED);

            $refund->setProcessedAt(new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Europe/Paris')
            ));

            $refund->setProcessingToken(null);
            $refund->setProcessingStartedAt(null);
        });

        $this->logger->info(
            'Remboursement entièrement exécuté.',
            [
                'refundId' => $id,
                'stripeRefundId' => $refund->getStripeRefundId(),
                'stripeTransferReversalId' => $refund->getStripeTransferReversalId(),
            ]
        );

    } catch (\Throwable $e) {

            // Une erreur technique ne signifie pas nécessairement
            // que Stripe a refusé le remboursement.

            

            $this->logger->error(
                'Erreur pendant le traitement du remboursement.',
                [
                    'refundId' => $id,
                    'error' => $e->getMessage(),
                ]
            );

            throw $e;
        }
    }

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


    public function resume(int $id): void
    {
        // 1. Récupération initiale des identifiants

        $initialRefund = $this->refundRepository->findById($id);

        if (!$initialRefund) {
            throw new \RuntimeException('Remboursement introuvable.');
        }

        $initialSellerPayment = $initialRefund->getSellerPayment();

        if (!$initialSellerPayment) {
            throw new \RuntimeException('Paiement vendeur introuvable.');
        }

        $initialOrder = $initialSellerPayment->getOrder();

        if (!$initialOrder) {
            throw new \RuntimeException('Commande introuvable.');
        }

        $orderId = $initialOrder->getId();
        $sellerPaymentId = $initialSellerPayment->getId();

        $connection = $this->em->getConnection();
        $connection->beginTransaction();

        try {
            // 2. Verrouillage Order -> SellerPayment -> Refund

            $order = $this->em->find(Order::class, $orderId);

            if (!$order) {
                throw new \RuntimeException('Commande introuvable.');
            }

            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);

            $sellerPayment = $this->em->find(
                SellerPayment::class,
                $sellerPaymentId
            );

            if (!$sellerPayment) {
                throw new \RuntimeException('Paiement vendeur introuvable.');
            }

            $this->em->refresh($sellerPayment, LockMode::PESSIMISTIC_WRITE);

            $refund = $this->em->find(Refund::class, $id);

            if (!$refund) {
                throw new \RuntimeException('Remboursement introuvable.');
            }

            $this->em->refresh($refund, LockMode::PESSIMISTIC_WRITE);

            // 3. Seul un remboursement PROCESSING peut être repris

            if ($refund->getStatus() !== RefundStatus::PROCESSING) {
                throw new \RuntimeException(
                    'Ce remboursement ne peut pas être repris.'
                );
            }

            // 4. Vérification de l'expiration du token

            $now = new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Europe/Paris')
            );

            $startedAt = $refund->getProcessingStartedAt();
            $currentToken = $refund->getProcessingToken();

            $expiration = $now->modify('-15 minutes');

            $leaseExpired = !$startedAt || $startedAt <= $expiration;

            if ($currentToken && !$leaseExpired) {
                throw new \RuntimeException(
                    'Ce remboursement est déjà en cours de traitement.'
                );
            }

            // 5. Vérification des associations

            if (
                !$order->getStripePaymentIntentId()
                || $sellerPayment->getOrder()->getId() !== $order->getId()
                || $refund->getSellerPayment()->getId() !== $sellerPayment->getId()
            ) {
                throw new \RuntimeException(
                    'Les associations entre commande et paiement sont incohérentes.'
                );
            }

            // 6. Nouvelle réservation

            $processingToken = bin2hex(random_bytes(32));

            $refund->setProcessingToken($processingToken);
            $refund->setProcessingStartedAt($now);

            $this->em->flush();

            $paymentIntentId = $order->getStripePaymentIntentId();
            $sellerAmount = (int) ($refund->getSellerRefundAmount() ?? 0);
            $transferId = $sellerPayment->getStripeTransferId();

            $connection->commit();

        } catch (\Throwable $e) {

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $e;
        }

        // 7. Reprise des opérations Stripe

        $this->processReservedRefund(
            $id,
            $refund,
            $paymentIntentId,
            $sellerAmount,
            $transferId,
            $processingToken
        );
    }


///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    public function execute(int $id): void
    {
        // 1. Première récupération pour connaître les identifiants
        $initialRefund = $this->refundRepository->findById($id);

        if (!$initialRefund) {
            throw new \RuntimeException('Remboursement introuvable.');
        }

        $initialSellerPayment = $initialRefund->getSellerPayment();

        if (!$initialSellerPayment) {
            throw new \RuntimeException('Paiement vendeur introuvable.');
        }

        $initialOrder = $initialSellerPayment->getOrder();

        if (!$initialOrder) {
            throw new \RuntimeException('Commande introuvable.');
        }

        $orderId = $initialOrder->getId();
        $sellerPaymentId = $initialSellerPayment->getId();

        // Variables qui seront utilisées après la transaction
        $refund = null;
        $paymentIntentId = null;
        $sellerAmount = 0;
        $transferId = null;
        $processingToken = null;

        // =====================================================
        // PHASE 1 : TRANSACTION ET RÉSERVATION DU REMBOURSEMENT
        // =====================================================

        $connection = $this->em->getConnection();
        $connection->beginTransaction();

        try {

            // 2. Verrouillage dans un ordre constant :
            // Order -> SellerPayment -> Refund

            // Order
            $order = $this->em->find(Order::class, $orderId);

            if (!$order) {
                throw new \RuntimeException('Commande introuvable.');
            }

            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);

            // SellerPayment
            $sellerPayment = $this->em->find(
                SellerPayment::class,
                $sellerPaymentId
            );

            if (!$sellerPayment) {
                throw new \RuntimeException('Paiement vendeur introuvable.');
            }

            $this->em->refresh($sellerPayment, LockMode::PESSIMISTIC_WRITE);

            // Refund
            $refund = $this->em->find(Refund::class, $id);

            if (!$refund) {
                throw new \RuntimeException('Remboursement introuvable.');
            }

            $this->em->refresh($refund, LockMode::PESSIMISTIC_WRITE);

            // 3. Vérification du statut

            if (
                $refund->getStatus() !== RefundStatus::CONFIRMED
                && !(
                    $refund->getStatus() === RefundStatus::FAILED
                    && !$refund->getStripeRefundId()
                )
            ) {
                throw new \RuntimeException(
                    'Ce remboursement ne peut pas être exécuté.'
                );
            }

            // 4. Récupération et validation des montants

            $totalAmount = (int) $refund->getTotalRefundAmount();
            $sellerAmount = (int) ($refund->getSellerRefundAmount() ?? 0);
            $platformAmount = (int) ($refund->getPlatformContribution() ?? 0);

            if ($totalAmount <= 0) {
                throw new \RuntimeException(
                    'Le montant du remboursement est invalide.'
                );
            }

            if ($sellerAmount < 0 || $platformAmount < 0) {
                throw new \RuntimeException(
                    'Les montants ne peuvent pas être négatifs.'
                );
            }

            if ($sellerAmount + $platformAmount !== $totalAmount) {
                throw new \RuntimeException(
                    'La répartition du remboursement est incorrecte.'
                );
            }

            // 5. Vérification du PaymentIntent

            if (
                !$order->getStripePaymentIntentId()
                || $sellerPayment->getOrder()->getId() !== $order->getId()
                || $refund->getSellerPayment()->getId() !== $sellerPayment->getId()
            ) {
                throw new \RuntimeException(
                    'Les associations entre commande et paiement sont incohérentes.'
                );
            }

            $paymentIntentId = $order->getStripePaymentIntentId();

            // 6. Contrôle du cumul pour ce SellerPayment

            $alreadyRefundedForSellerPayment =
                $this->refundRepository->getTotalCustomerRefundedForSellerPayment(
                    $sellerPayment,
                    $id
                );

            $sellerPaymentLimit = (int) $sellerPayment->getTotalAmount();

            if (
                $alreadyRefundedForSellerPayment + $totalAmount
                > $sellerPaymentLimit
            ) {
                throw new \RuntimeException(
                    'Le montant cumulé des remboursements dépasse le montant payé pour ce vendeur.'
                );
            }

            // 7. Contrôle du cumul sur toute la commande

            $alreadyRefundedForOrder =
                $this->refundRepository->getTotalCustomerRefundedForOrder(
                    $order,
                    $id
                );

            $capturedAmount = (int) $order->getAmountCaptured();

            if (
                $alreadyRefundedForOrder + $totalAmount
                > $capturedAmount
            ) {
                throw new \RuntimeException(
                    'Le montant cumulé des remboursements dépasse le montant encaissé sur la commande.'
                );
            }

            // 8. Contrôle du montant réellement transféré au vendeur

            $transferId = $sellerPayment->getStripeTransferId();

            if ($sellerAmount > 0 && $transferId) {

                $alreadyReversed =
                    $this->refundRepository->getTotalSellerReversedForSellerPayment(
                        $sellerPayment,
                        $id
                    );

                $sellerTransferLimit =
                    (int) $sellerPayment->getTransferredAmount();

                if ($sellerTransferLimit <= 0) {
                    throw new \RuntimeException(
                        'Le montant réellement transféré au vendeur est introuvable.'
                    );
                }

                if (
                    $alreadyReversed + $sellerAmount
                    > $sellerTransferLimit
                ) {
                    throw new \RuntimeException(
                        'Le montant cumulé des annulations dépasse le montant transféré au vendeur.'
                    );
                }
            }

           // 9. Réservation du remboursement

            $processingToken = bin2hex(random_bytes(32));

            $refund->setStatus(RefundStatus::PROCESSING);
            $refund->setProcessingToken($processingToken);
            $refund->setProcessingStartedAt(new \DateTimeImmutable(
                'now',
                new \DateTimeZone('Europe/Paris')
            ));

            $this->em->flush();

            // 10. Libération des verrous
            $connection->commit();

        } catch (\Throwable $e) {

            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $e;
        }

        // =====================================================
        // PHASE 2 : APPELS STRIPE HORS TRANSACTION SQL
        // =====================================================
        $this->processReservedRefund(
            $id,
            $refund,
            $paymentIntentId,
            $sellerAmount,
            $transferId,
            $processingToken
        );
       
    }

}

/*
Premier lancement
CONFIRMED
Création du remboursement chez Stripe.


Stripe répond
- succeeded : on poursuit vers le reversement vendeur.
- pending : on conserve PROCESSING.
- failed : on passe à FAILED.


Reprise après attente

On récupère le remboursement existant avec retrieveRefund(), sans en créer un deuxième.


Reversement vendeur

On effectue le reversal s'il est nécessaire et qu'il n'a pas déjà été enregistré.


SUCCEEDED
Remboursement global terminé. 
*/

