<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Repository\SellerPaymentRepositoryInterface;
use App\SellerPayments\Domain\Entity\SellerPayment;


final class FindSPByOrderAndSeller
{
    public function __construct(
        private SellerPaymentRepositoryInterface $repository,
       
      
    ){}

    public function execute($orderId, $sellerId): ?SellerPayment
    {
      
        $SP = $this->repository->findByOrderAndSeller($orderId, $sellerId);

        

        return $SP;
    }
}