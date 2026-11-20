<?php

namespace App\Payments\Application\UseCase;

use App\Payments\Domain\Payment\StripeConnectGatewayInterface;
use App\SellerPayments\Domain\Entity\SellerPayment;
use Doctrine\ORM\EntityManagerInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;

final class PaySeller
{
    public function __construct(
        private StripeConnectGatewayInterface $stripeConnectGateway,
        private EntityManagerInterface $entityManager,
        private RefundRepositoryInterface $refundRepository
    ) {
    }

    public function execute(SellerPayment $sellerPayment): void
    {
        // Un transfert existe déjà
        if ($sellerPayment->getStripeTransferId()) {
            return;
        }

        $seller = $sellerPayment->getSeller();

        if (!$seller) {
            throw new \RuntimeException('Vendeur introuvable.');
        }

        $stripeConnectAccountId = $seller->getStripeConnectAccountId();

        if (!$stripeConnectAccountId) {
            throw new \RuntimeException(
                'Le vendeur ne possède pas de compte Stripe Connect.'
            );
        }

        $order = $sellerPayment->getOrder();

        if (!$order) {
            throw new \RuntimeException('Commande introuvable.');
        }

        $paymentIntentId = $order->getStripePaymentIntentId();

        if (!$paymentIntentId) {
            throw new \RuntimeException(
                'PaymentIntent Stripe introuvable.'
            );
        }

        /*
         * Récupération du montant fixé lors d'une éventuelle
         * tentative précédente.
         */
        if ($sellerPayment->getTransferAmount() !== null) {

            $amount = (int) $sellerPayment->getTransferAmount();

        } else {

            // Montant initial prévu pour le vendeur
            $initialAmount = (int) $sellerPayment->getSellerAmount();

            // Remboursements déjà effectués à la charge du vendeur
            // avant la création du transfert.
            $alreadyRefunded = $this->refundRepository
                ->getTotalSellerRefundedBeforeTransfer($sellerPayment);

            // Montant réellement transférable
            $amount = $initialAmount - $alreadyRefunded;

            if ($amount < 0) {
                throw new \RuntimeException(
                    'Les remboursements dépassent le montant prévu pour le vendeur.'
                );
            }

            // On fixe définitivement le montant avant l'appel Stripe.
            $sellerPayment->setTransferAmount((string) $amount);

            $sellerPayment->setUpdatedAt(
                new \DateTimeImmutable(
                    'now',
                    new \DateTimeZone('Europe/Paris')
                )
            );

            // Enregistrement préalable pour sécuriser les nouvelles tentatives.
            $this->entityManager->flush();
        }

        // Aucun transfert nécessaire.
        if ($amount === 0) {
            return;
        }

        if ($amount < 0) {
            throw new \RuntimeException(
                'Le montant du transfert ne peut pas être négatif.'
            );
        }

        try {

            $transferId = $this->stripeConnectGateway->createTransfer(
                $amount,
                $sellerPayment->getCurrency() ?? 'EUR',
                $stripeConnectAccountId,
                $paymentIntentId,
                'seller_payment_' . $sellerPayment->getId() . '_transfer_v1'
            );

            // Enregistrement du transfert réellement effectué.
            $sellerPayment->setStripeTransferId($transferId);

            $sellerPayment->setTransferredAmount((string) $amount);

            $sellerPayment->setPaidToSellerAt(
                new \DateTimeImmutable(
                    'now',
                    new \DateTimeZone('Europe/Paris')
                )
            );

            $sellerPayment->setUpdatedAt(
                new \DateTimeImmutable(
                    'now',
                    new \DateTimeZone('Europe/Paris')
                )
            );

            $this->entityManager->flush();

        } catch (\Throwable $e) {

            $sellerPayment->setUpdatedAt(
                new \DateTimeImmutable(
                    'now',
                    new \DateTimeZone('Europe/Paris')
                )
            );

            $this->entityManager->flush();

            throw $e;
        }
    }
}
