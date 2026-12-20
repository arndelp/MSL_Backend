<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Domain\Repository\ShipmentRepositoryInterface;
use App\SellerPayments\Application\Mapper\ShipmentAddressMapper;
use App\SellerPayments\Application\DTO\ShipmentAddressDTO;

final class RecordShipmentAddress
{
    public function __construct(
        private ShipmentAddressMapper $shipmentMapper,
        private ShipmentRepositoryInterface $shipmentRepository,
        
    ) {}
    public function execute(Shipment $shipment, ShipmentAddressDTO $dto): ?Shipment
    {
        $shipment = $this->shipmentMapper->toEntity($dto, $shipment);

        $shipment = $this->shipmentRepository->save($shipment);

        return $shipment;
    }
}