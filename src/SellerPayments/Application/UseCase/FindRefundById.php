<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;

// uniquement une récupération d'un livre par Id => pas de DTO

class FindRefundById
{
    public function __construct(private RefundRepositoryInterface $refundRepository) {}

    public function execute(int $id): ?Refund
    {
    $refund = $this->refundRepository->findById($id);
        
    return $refund;    
    }
}