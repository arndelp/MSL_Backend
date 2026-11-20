<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;

final class FindAllNewRefundRequests
{
    public function __construct(
        private RefundRepositoryInterface $repository,
    ){}

    public function execute(): array
    {
        return $this->repository->findAllNewRefundRequests();
    }
}