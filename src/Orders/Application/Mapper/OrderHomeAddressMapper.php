<?php

namespace App\Orders\Application\Mapper;

use App\Orders\Domain\Entity\Order;
use App\Orders\Application\DTO\OrderHomeAddressDTO;
use Symfony\Bundle\SecurityBundle\Security;


class OrderHomeAddressMapper
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function toEntity(OrderHomeAddressDTO $dto, Order $order): Order
    {
        $order->setShippingLastname($dto->shipping_lastname);
        $order->setShippingFirstname($dto->shipping_firstname);               
        $order->setShippingAddressLine1($dto->shipping_address_line_1);
        $order->setShippingAddressLine2($dto->shipping_address_line_2);
        $order->setShippingPostalCode($dto->shipping_postal_code);
        $order->setShippingCity($dto->shipping_city);
        $order->setShippingPhoneNumber($dto->shipping_phone_number);
        $order->setShippingCountry($dto->shipping_country);

        return $order;
    }

    public function toDTO(Order $order): OrderHomeAddressDTO
    {
        $dto = new OrderHomeAddressDTO();
        $dto->shipping_lastname = $order->getShippingLastname();
        $dto->shipping_firstname = $order->getShippingFirstname();                
        $dto->shipping_address_line_1 = $order->getShippingAddressLine1();
        $dto->shipping_address_line_2 = $order->getShippingAddressLine2();
        $dto->shipping_postal_code = $order->getShippingPostalCode();
        $dto->shipping_city = $order->getShippingCity();
        $dto->shipping_phone_number = $order->getShippingPhoneNumber();
        $dto->shipping_country = $order->getShippingCountry();

        return $dto;
    }
}