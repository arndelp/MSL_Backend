<?php

namespace App\SellerPayments\Application\Mapper;
use App\SellerPayments\Application\DTO\ShippingRateDTO;
use App\SellerPayments\Domain\Entity\ShippingRate;
use App\Enum\ShippingMethod;
use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;

class ShippingRateMapper
{
    public static function toDTO($shippingRate): ShippingRateDTO
    {
        $dto = new ShippingRateDTO();
        $dto->id = $shippingRate->getId();
        $dto->shippingMethod = $shippingRate->getShippingMethod()->value;
        $dto->minWeight = $shippingRate->getMinWeight();
        $dto->maxWeight = $shippingRate->getMaxWeight();
        $dto->price = $shippingRate->getPrice();

        return $dto;
    }

    public static function toEntity(ShippingRateDTO $dto, ShippingRateRepositoryInterface $shippingRateRepository): ShippingRate
    {
        //S’il y a un id dans le DTO → on suppose qu’on veut mettre à jour un sponsor existant.
        if ($dto->id) {
            $shippingRate = $shippingRateRepository->findById($dto->id);
            if (!$shippingRate) {
                throw new \Exception("ShippingRate with id {$dto->id} not found.");
            }
        } else {
            $shippingRate = new ShippingRate(); 
        }
        
        $shippingRate->setShippingMethod(ShippingMethod::from($dto->shippingMethod));
        $shippingRate->setMinWeight($dto->minWeight);
        $shippingRate->setMaxWeight($dto->maxWeight);
        $shippingRate->setPrice($dto->price);

        return $shippingRate;
    }
}