<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Domain\Repository\ShipmentRepositoryInterface;
use App\SellerPayments\Application\Mapper\ShipmentRelayAddressMapper;
use App\SellerPayments\Application\DTO\ShipmentRelayAddressDTO;

final class RecordShipmentRelayAddress
{
    public function __construct(
        private ShipmentRelayAddressMapper $shipmentRelayMapper,
        private ShipmentRepositoryInterface $shipmentRepository,
        
    ) {}
    public function execute(Shipment $shipment, ShipmentRelayAddressDTO $dto): ?Shipment
    {
        $shipment = $this->shipmentRelayMapper->toEntity($dto, $shipment);

        $shipment = $this->shipmentRepository->save($shipment);

        return $shipment;
    }
}