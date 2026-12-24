<?php

namespace App\SellerPayments\Application\UseCase;

use App\Enum\ShippingMethod;
use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Domain\Repository\ShipmentRepositoryInterface;

final class RecordShipmentShippingMethod
{
    public function __construct(
        private ShipmentRepositoryInterface $shipmentRepository,
    ) {}

    public function execute(
        Shipment $shipment,
        ShippingMethod $shippingMethod,
        int $itemsWeight,
        int $totalWeight,
        int $shippingCost
    ): Shipment {

        // 1. Mise à jour du Shipment
        $shipment->setShippingMethodSelected($shippingMethod);
        $shipment->setItemsWeight($itemsWeight);
        $shipment->setTotalWeight($totalWeight);
        $shipment->setShippingCost((string) $shippingCost);

        $shipment->setUpdatedAt(
            new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
        );

        // 2. Récupération du SellerPayment associé
        $sellerPayment = $shipment->getSellerPayment();

        if (!$sellerPayment) {
            throw new \DomainException(
                'Aucun paiement vendeur associé à cette expédition.'
            );
        }

        // 3. Mise à jour des montants du SellerPayment
        $sellerPayment->setShippingAmount((string) $shippingCost);

        $sellerPaymentTotal =
            (int) $sellerPayment->getSubtotalAmount() + $shippingCost;

        $sellerPayment->setTotalAmount((string) $sellerPaymentTotal);

        // 4. Recalcul du montant total de la commande
        $order = $sellerPayment->getOrder();

        if (!$order) {
            throw new \DomainException(
                'Aucune commande associée à ce paiement vendeur.'
            );
        }

        $orderTotal = 0;

        foreach ($order->getSellerPayments() as $payment) {
            $orderTotal += (int) $payment->getTotalAmount();
        }

        $order->setTotalAmount((string) $orderTotal);

        $order->setUpdatedAt(
            new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
        );

        // 5. Enregistrement
        $this->shipmentRepository->save($shipment);

        return $shipment;
    }
}