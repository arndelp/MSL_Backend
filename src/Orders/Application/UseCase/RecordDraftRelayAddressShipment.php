<?php

namespace App\Orders\Application\UseCase;

use App\Orders\Domain\Repository\OrderRepositoryInterface;
use App\Orders\Application\DTO\OrderRelayAddressDTO;
use App\Orders\Application\Mapper\OrderRelayAddressMapper;
use App\Orders\Domain\Entity\Order;


final class RecordDraftRelayAddressShipment
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private OrderRelayAddressMapper $orderRelayAddressMapper,

    ) {
    }

    public function execute(Order $order, OrderRelayAddressDTO $dto): void
    {
        $order=$this->orderRelayAddressMapper->toEntity($dto, $order);

        $order->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')));

        $order = $this->orderRepository->save($order);
        
       
    }
}