<?php

namespace App\SellerPayments\Application\Mapper;

use App\SellerPayments\Application\DTO\RefundDTO;
use App\SellerPayments\Domain\Entity\Refund;
use App\Enum\RefundReason;
use App\Enum\RefundType;

class RefundMapper
{
    public function toEntity(RefundDTO $dto): Refund
    {
        $refund = new Refund();

        $refund->setReason(
            RefundReason::from($dto->reason)
        );

        $refund->setAmount($dto->amount);

        $refund->setType(
            RefundType::from($dto->type)
        );
        
        return $refund;
    }
}