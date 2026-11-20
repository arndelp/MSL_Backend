<?php

namespace App\SellerPayments\Application\Mapper;

use App\SellerPayments\Application\DTO\RefundAmountDTO;
use App\SellerPayments\Domain\Entity\Refund;


class RefundAmountMapper
{
    public function toEntity(RefundAmountDTO $dto): Refund
    {
        $refund = new Refund();

        

        $refund->setSellerRefundAmount($dto->sellerRefundAmount);

        $refund->setPlatformContribution($dto->platformContribution);

       
        
        return $refund;
    }
}