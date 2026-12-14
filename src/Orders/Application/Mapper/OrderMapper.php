<?php

namespace App\Orders\Application\Mapper;

use App\Orders\Domain\Entity\Order;
use App\Orders\Application\DTO\OrderDTO;
use Symfony\Bundle\SecurityBundle\Security;

class OrderMapper
{
    public function __construct(
        private Security $security,
    ){}

    
    

    public function toEntity(OrderDTO $orderDTO): Order
{
    $order = new Order();    

    // Valeurs par défaut
    $order->setCurrency("EUR");
    $order->setTotalAmount(0); // recalculé dans le UseCase
    $order->setCreatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));
 

    return $order;
}


}