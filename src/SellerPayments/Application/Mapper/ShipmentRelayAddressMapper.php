<?php

namespace App\SellerPayments\Application\Mapper;

use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Application\DTO\ShipmentRelayAddressDTO;
use Symfony\Bundle\SecurityBundle\Security;

class ShipmentRelayAddressMapper
{
    public function __construct(
        private Security $security,
    ){}    

    public function toEntity(ShipmentRelayAddressDTO  $dto, Shipment $shipment): Shipment
{
    // Adresse
    $shipment->setShippingFirstname($dto->shipping_firstname);
    $shipment->setShippingLastname($dto->shipping_lastname);
    $shipment->setShippingPhoneNumber($dto->shipping_phone_number);
    $shipment->setRelayPointCode($dto->relay_point_code);
    $shipment->setRelayPointName($dto->relay_point_name);
    $shipment->setRelayPointAddress($dto->relay_point_address);
    $shipment->setRelayPointPostalCode($dto->relay_point_postal_code);
    $shipment->setRelayPointCity($dto->relay_point_city);
    $shipment->setRelayPointCountry($dto->relay_point_country);
    

   

    // Valeurs par défaut       
    $shipment->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));
 

    return $shipment;
}

public function toDTO(Shipment $shipment): ShipmentAddressDTO 
{
    $dto = new ShipmentAddressDTO();
    $dto->shipping_firstname = $shipment->getShippingFirstname();
    $dto->shipping_lastname = $shipment->getShippingLastname();
    $dto->shipping_phone_number = $shipment->getShippingPhoneNumber();
    $dto->relay_point_code = $shipment->getRelayPointCode();
    $dto->relay_point_name = $shipment->getRelayPointName();
    $dto->relay_point_address = $shipment->getRelayPointAddress();
    $dto->relay_point_postal_code = $shipment->getRelayPointPostalCode();
    $dto->relay_point_city = $shipment->getRelayPointCity();
    $dto->relay_point_country = $shipment->getRelayPointCountry();

   

    return $dto;
}

}