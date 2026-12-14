<?php

namespace App\SellerPayments\Domain\Repository;

use App\SellerPayments\Domain\Entity\ShippingRate;
use App\Enum\ShippingMethod;

interface ShippingRateRepositoryInterface
{
    public function save(ShippingRate $shippingRate): void;

    public function findRateForWeight(ShippingMethod $shippingMethod, int $totalWeight): ?ShippingRate;

    public function findAll(): array;

    public function findById(int $id): ?ShippingRate;

    public function delete(int $id): void;
}