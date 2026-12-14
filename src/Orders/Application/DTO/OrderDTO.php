<?php

namespace App\Orders\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use App\Orders\Application\DTO\OrderItemDTO;




final class OrderDTO
{
    
    /** @var OrderItemDTO[] */
    #[Assert\Count(min: 1, minMessage: "La commande doit contenir au moins un article.")]
    #[Assert\Valid] 
    public array $order_items = [];

    public function setOrderItems(array $items): void
{
    $this->order_items = array_map(function ($item) {
        return new OrderItemDTO(
            $item['book_id'] ?? $item['id'] ?? null,
            $item['quantity'] ?? null
        );
    }, $items);
}


    public function __construct(
       
       
        array $order_items = []
    ) {
       
        $this->setOrderItems($order_items);
    }
}

              

