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
        ): Shipment
    {


        $shipment->setShippingMethodSelected($shippingMethod);

        $shipment->setItemsWeight($itemsWeight);
        $shipment->setTotalWeight($totalWeight);
        $shipment->setShippingCost((string) $shippingCost);

        $shipment->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));

        $this->shipmentRepository->save($shipment);

        return $shipment;

    }


}








