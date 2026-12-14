<?php

namespace App\SellerPayments\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class ShippingRateDTO
{
    public ?int $id = null;

    #[Assert\NotBlank(message: "Veuillez remplir ce champ")]
    #[Assert\Choice(choices: ['colissimo_home', 'mondial_relay'])]
    public string $shippingMethod;

    #[Assert\NotBlank(message: "Veuillez remplir ce champ")]
    #[Assert\Positive]
    public int $minWeight;

    #[Assert\NotBlank(message: "Veuillez remplir ce champ")]
    #[Assert\PositiveOrZero]
    public int $maxWeight;

    #[Assert\NotBlank(message: "Veuillez remplir ce champ")]
    public string $price;
}