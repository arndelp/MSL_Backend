<?php

namespace App\SellerPayments\Application\Mapper;

use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Application\DTO\ShipmentAddressDTO;
use Symfony\Bundle\SecurityBundle\Security;

class ShipmentAddressMapper
{
    public function __construct(
        private Security $security,
    ){}    

    public function toEntity(ShipmentAddressDTO  $dto, Shipment $shipment): Shipment
{
    // Adresse
    $shipment->setShippingFirstname($dto->shipping_firstname);
    $shipment->setShippingLastname($dto->shipping_lastname);
    $shipment->setShippingPhoneNumber($dto->shipping_phone_number);
    $shipment->setShippingAddressLine1($dto->shipping_address_line_1);
    $shipment->setShippingAddressLine2($dto->shipping_address_line_2);
    $shipment->setShippingPostalCode($dto->shipping_postal_code);
    $shipment->setShippingCity($dto->shipping_city);
    $shipment->setShippingCountry($dto->shipping_country);
    

   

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
    $dto->shipping_address_line_1 = $shipment->getShippingAddressLine1();
    $dto->shipping_address_line_2 = $shipment->getShippingAddressLine2();
    $dto->shipping_postal_code = $shipment->getShippingPostalCode();
    $dto->shipping_city = $shipment->getShippingCity();
    $dto->shipping_country = $shipment->getShippingCountry();

   

    return $dto;
}

}