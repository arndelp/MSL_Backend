<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Application\DTO\ShippingRateDTO;
use App\SellerPayments\Application\Mapper\ShippingRateMapper;
use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;

class SaveShippingRate
{
    public function __construct(
        private ShippingRateRepositoryInterface $shippingRateRepository,
        private ShippingRateMapper $shippingRateMapper
    ) {}

    public function execute(ShippingRateDTO $dto, bool $new): void
    {
        $shippingRate = $this->shippingRateMapper->toEntity($dto, $this->shippingRateRepository);
        $this->shippingRateRepository->save($shippingRate);
    }
}