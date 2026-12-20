<?php

namespace App\Orders\Application\Mapper;

use App\Orders\Domain\Entity\Order;
use App\Orders\Application\DTO\OrderRelayAddressDTO;
use Symfony\Bundle\SecurityBundle\Security;


class OrderRelayAddressMapper
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function toEntity(OrderRelayAddressDTO $dto, Order $order): Order
    {
        $order->setShippingLastname($dto->shipping_lastname);
        $order->setShippingFirstname($dto->shipping_firstname);   
        $order->setShippingPhoneNumber($dto->shipping_phone_number);   
        $order->setRelayPointCode($dto->relay_point_code);           
        $order->setRelayPointName($dto->relay_point_name);
        $order->setRelayPointAddress($dto->relay_point_address);
        $order->setRelayPointPostalCode($dto->relay_point_postal_code);
        $order->setRelayPointCity($dto->relay_point_city);        
        $order->setRelayPointCountry($dto->relay_point_country);

        return $order;
    }

    public function toDTO(Order $order): OrderHomeAddressDTO
    {
        $dto = new OrderHomeAddressDTO();
        $dto->shipping_lastname = $order->getShippingLastname();
        $dto->shipping_firstname = $order->getShippingFirstname();   
        $dto->shipping_phone_number = $order->getShippingPhoneNumber();             
        $dto->relay_point_code = $order->getRelayPointCode();
        $dto->relay_point_name = $order->getRelayPointName();
        $dto->relay_point_address = $order->getRelayPointAddress();
        $dto->relay_point_postal_code = $order->getRelayPointPostalCode();
        $dto->relay_point_city = $order->getRelayPointCity();        
        $dto->shipping_country = $order->getShippingCountry();

        return $dto;
    }
}