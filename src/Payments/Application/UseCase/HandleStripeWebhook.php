<?php

namespace App\Payments\Application\UseCase;

use App\Enum\SellerPaymentStatus;
use App\Orders\Domain\Repository\OrderRepositoryInterface;
use App\SellerPayments\Domain\Service\SellerNotificationMailerInterface;
use Psr\Log\LoggerInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;



final class HandleStripeWebhook
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private SellerNotificationMailerInterface $sellerNotification,
        private LoggerInterface $logger,
        private RefundRepositoryInterface $refundRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function execute(\Stripe\Event $event): void
    {
        $this->logger->info('Stripe webhook reçu', [
            'type' => $event->type,
        ]);

        switch ($event->type) {

            case 'checkout.session.completed':

            /** @var \Stripe\Checkout\Session $session */
            $session = $event->data->object;

            

            $this->logger->info('Checkout Session Stripe', [
                'session_id' => $session->id,
                'payment_intent' => $session->payment_intent,
                'payment_status' => $session->payment_status,
                'status' => $session->status,
            ]);

            $connection = $this->entityManager->getConnection();
            $paymentsToNotify = [];

            $connection->beginTransaction();

            try {

                $order = $this->orderRepository
                    ->findByStripeSessionId($session->id);

                

                if (!$order) {

                    $this->logger->error(
                        'Commande introuvable pour la session Stripe',
                        ['stripe_session_id' => $session->id]
                    );

                    $connection->commit();
                    return;
                }

                /*
                * Verrouillage et relecture de la commande.
                * Un autre webhook doit attendre la fin de cette transaction.
                */
                $this->entityManager->refresh(
                    $order,
                    LockMode::PESSIMISTIC_WRITE
                );

                $this->logger->info('WEBHOOK : commande rafraîchie', [
                    'orderId' => $order->getId(),
                    'authorizedAt' => $order->getAuthorizedAt()?->format('Y-m-d H:i:s'),
                ]);

                /*
                * Vérification après acquisition du verrou.
                */
                if ($order->getAuthorizedAt() !== null) {

                    $this->logger->info(
                        'Commande déjà autorisée, événement Stripe ignoré.',
                        [
                            'orderId' => $order->getId(),
                            'sessionId' => $session->id,
                        ]
                    );

                    $connection->commit();
                    return;
                }

                $now = new \DateTimeImmutable(
                    'now',
                    new \DateTimeZone('Europe/Paris')
                );

                $order->setStripePaymentIntentId(
                    $session->payment_intent
                );

                $order->setAuthorizedAt($now);
                $order->setUpdatedAt($now);

                /*
                * Réservation du stock.
                */
                foreach ($order->getOrderItems() as $item) {
                    $item->getBook()->reserve(
                        $item->getQuantity()
                    );
                }

                /*
                * Préparation des paiements vendeurs.
                */
                foreach ($order->getSellerPayments() as $payment) {

                    $payment->setStatus(
                        SellerPaymentStatus::WAITING_SELLER_CONFIRMATION
                    );

                    $payment->setUpdatedAt($now);

                    if ($payment->getConfirmationToken() === null) {

                        $payment->setConfirmationToken(
                            bin2hex(random_bytes(32))
                        );

                        $payment->setConfirmationTokenExpiresAt(
                            new \DateTimeImmutable(
                                '+48 hours',
                                new \DateTimeZone('Europe/Paris')
                            )
                        );
                    }

                    $paymentsToNotify[] = $payment;
                }

                $this->orderRepository->save($order);

                /*
                * La transaction est validée avant les notifications.
                */
                $connection->commit();

            } catch (\Throwable $e) {

                if ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }

                throw $e;
            }

            /*
            * Les emails partent uniquement après validation en base. Ceux sont ces mails qu'il faut pouvoir envoyer manuellement s'il y a un soucis
            */
            foreach ($paymentsToNotify as $payment) {
                try {
                    $this->sellerNotification->sendOrderConfirmation($payment);
                } catch (\Throwable $e) {
                    $this->logger->error('Échec de notification vendeur', [
                        'sellerPaymentId' => $payment->getId(),
                        'exception' => $e->getMessage(),
                    ]);
                }
            }

            break;
            
            
            case 'refund.created':
            case 'refund.updated':
            case 'refund.failed':

                /** @var \Stripe\Refund $stripeRefund */
                $stripeRefund = $event->data->object;

                $this->logger->info('Événement remboursement Stripe reçu', [
                    'event' => $event->type,
                    'stripeRefundId' => $stripeRefund->id,
                    'stripeStatus' => $stripeRefund->status,
                ]);

                $refund = $this->refundRepository
                    ->findByStripeRefundId($stripeRefund->id);

                if (!$refund) {
                    $this->logger->warning(
                        'Remboursement MSL introuvable pour cet événement Stripe.',
                        [
                            'stripeRefundId' => $stripeRefund->id,
                        ]
                    );

                    return;
                }

                /*
                * Le traitement du remboursement est exclusivement
                * géré par ExecuteStripeRefund.
                *
                * Ce use case vérifie l'état Stripe, effectue si nécessaire
                * le reversement vendeur et met à jour le statut MSL.
                *
                * Le webhook ne doit donc pas modifier le Refund.
                */

                $this->logger->info(
                    'État Stripe reçu : le traitement MSL reste sous la responsabilité de ExecuteStripeRefund.',
                    [
                        'refundId' => $refund->getId(),
                        'stripeStatus' => $stripeRefund->status,
                        'mslStatus' => $refund->getStatus()->value,
                    ]
                );

                break;              
        }
    }
}