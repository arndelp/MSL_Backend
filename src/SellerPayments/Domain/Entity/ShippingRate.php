<?php

namespace App\SellerPayments\Domain\Entity;

use App\Enum\ShippingMethod;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\SellerPayments\Infrastructure\Repository\ShippingRateRepository;

#[ORM\Entity(repositoryClass: ShippingRateRepository::class)]
#[ORM\Table(name: 'shipping_rates')]
#[ORM\UniqueConstraint(
    name: 'unique_shipping_rate',
    columns: ['shipping_method', 'min_weight', 'max_weight']
)]
class ShippingRate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: ShippingMethod::class)]
    private ?ShippingMethod $shipping_method = null;

    #[ORM\Column]
    private ?int $min_weight = null; // grammes

    #[ORM\Column]
    private ?int $max_weight = null; // grammes

    #[ORM\Column(type: Types::BIGINT)]
    private ?string $price = null; // centimes

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShippingMethod(): ?ShippingMethod
    {
        return $this->shipping_method;
    }

    public function setShippingMethod(ShippingMethod $shipping_method): self
    {
        $this->shipping_method = $shipping_method;
        return $this;
    }

    public function getMinWeight(): ?int
    {
        return $this->min_weight;
    }

    public function setMinWeight(int $min_weight): self
    {
        $this->min_weight = $min_weight;
        return $this;
    }

    public function getMaxWeight(): ?int
    {
        return $this->max_weight;
    }

    public function setMaxWeight(int $max_weight): self
    {
        $this->max_weight = $max_weight;
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }
}