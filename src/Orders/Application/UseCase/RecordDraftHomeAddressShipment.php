<?php

namespace App\Orders\Application\UseCase;

use App\Orders\Domain\Repository\OrderRepositoryInterface;
use App\Orders\Application\DTO\OrderHomeAddressDTO;
use App\Orders\Application\Mapper\OrderHomeAddressMapper;
use App\Orders\Domain\Entity\Order;


final class RecordDraftHomeAddressShipment
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private OrderHomeAddressMapper $orderHomeAddressMapper,

    ) {
    }

    public function execute(Order $order, OrderHomeAddressDTO $dto): void
    {
        $order=$this->orderHomeAddressMapper->toEntity($dto, $order);

        $order->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));

        $order = $this->orderRepository->save($order);
        
       
    }
}