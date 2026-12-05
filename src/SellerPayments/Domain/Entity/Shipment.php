<?php

namespace App\SellerPayments\Domain\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\Enum\ShippingStatus;
use App\SellerPayments\Infrastructure\Repository\ShipmentRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;



#[ORM\Entity(repositoryClass: ShipmentRepository::class)]
#[ApiResource()]
class Shipment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column()]    
    private ?int $id = null;

    /*
     |--------------------------------------------------------------------------
     | Relations
     |--------------------------------------------------------------------------
     */

    #[ORM\OneToOne(inversedBy: 'shipment', targetEntity: SellerPayment::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?SellerPayment $sellerPayment = null;

    /*
     |--------------------------------------------------------------------------
     | Champs
     |--------------------------------------------------------------------------
     */

    #[ORM\Column(enumType: ShippingStatus::class, nullable:true)]
    private ?ShippingStatus $shipping_status = null;

    #[ORM\Column(length:100, nullable:true)]
    private ?string $carrier = null;

    #[ORM\Column(length:255, nullable:true)]
    private ?string $tracking_number = null;

    #[ORM\Column(length:255, nullable:true)]
    private ?string $shipping_label = null;

    #[ORM\Column(nullable:true)]
    private ?int $itemsWeight = null; // en grammes

     #[ORM\Column(nullable:true)]
    private ?int $totalWeight = null;

    #[ORM\Column(type: Types::BIGINT)]
    private ?string $shipping_cost = null;



     //Getter/Setter

    public function getSellerPayment(): ?SellerPayment
    {
        return $this->sellerPayment;
    }

    public function setSellerPayment(?SellerPayment $sellerPayment): static
    {
        $this->sellerPayment = $sellerPayment;

        return $this;
    }

    public function getShippingStatus(): ?ShippingStatus
    {
        return $this->shipping_status;
    }

    public function setShippingStatus(?ShippingStatus $shipping_status): self
    {
        $this->shipping_status = $shipping_status;
        return $this;
    }

    public function getCarrier(): ?string
    {
        return $this->carrier;
    }

    public function setCarrier(?string $carrier): self
    {
        $this->carrier = $carrier;
        return $this;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->tracking_number;
    }

    public function setTrackingNumber(?string $tracking_number): self
    {
        $this->tracking_number = $tracking_number;
        return $this;
    }

    public function getShippingLabel(): ?string
    {
        return $this->shipping_label;
    }

    public function setShippingLabel(?string $shipping_label): self
    {
        $this->shipping_label = $shipping_label;
        return $this;
    }

    public function getItemsWeight(): ?int
    {
        return $this->itemsWeight;
    }

    public function setItemsWeight(?int $itemsWeight): self
    {
        $this->itemsWeight = $itemsWeight;
        return $this;
    }   

    public function getTotalWeight(): ?int
    {
        return $this->totalWeight;
    }

    public function setTotalWeight(?int $totalWeight): self
    {
        $this->totalWeight = $totalWeight;
        return $this;
    }

    public function getShippingCost(): ?string
    {
        return $this->shipping_cost;
    }

    public function setShippingCost(?string $shipping_cost): self
    {
        $this->shipping_cost = $shipping_cost;
        return $this;
    }



}