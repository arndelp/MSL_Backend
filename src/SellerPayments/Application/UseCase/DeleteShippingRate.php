<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;

class DeleteShippingRate
{
    public function __construct(
        private ShippingRateRepositoryInterface $shippingRateRepository
    ) {}

    public function execute(int $id): void
    {
       
        if ($id) {
            $this->shippingRateRepository->delete($id);
        }
    }
}