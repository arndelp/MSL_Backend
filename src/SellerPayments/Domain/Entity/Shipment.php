<?php

namespace App\SellerPayments\Domain\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\Enum\ShippingStatus;
use App\Enum\ShippingMethod;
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

    #[ORM\Column(type: Types::BIGINT, nullable:true)]
    private ?string $shipping_cost = null;

    // Adresse de livraison    
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shipping_firstname = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shipping_lastname = null;   

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shipping_address_line_1 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $shipping_address_line_2 = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $shipping_postal_code = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $shipping_city = null;

    #[ORM\Column(length: 2, nullable: true)] // ISO 3166-1 alpha-2 country code (FR,BE,US, etc.)
    private ?string $shipping_country = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $shipping_phone_number = null;

    //Point relais   
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $relay_point_code = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $relay_point_name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $relay_point_address = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $relay_point_postal_code = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $relay_point_city = null;

    #[ORM\Column(length: 2, nullable: true)] // ISO 3166-1 alpha-2 country code (FR,BE,US, etc.)
    private ?string $relay_point_country = null;

    #[ORM\Column(enumType: ShippingMethod::class, nullable: true)]
    private ?ShippingMethod $shipping_method_selected = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updated_at = null;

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

    public function getShippingFirstname(): ?string
    {
        return $this->shipping_firstname;
    }

    public function setShippingFirstname(?string $shipping_Firstname):static
    {
        $this->shipping_firstname = $shipping_Firstname;

        return $this;
    }

    public function getShippingLastname(): ?string
    {
        return $this->shipping_lastname;
    }

    public function setShippingLastname(?string $shipping_lastname):static
    {
        $this->shipping_lastname = $shipping_lastname;

        return $this;
    }

    public function getShippingAddressLine1(): ?string
    {
        return $this->shipping_address_line_1;
    }

    public function setShippingAddressLine1(?string $shipping_address_line_1): static
    {
        $this->shipping_address_line_1 = $shipping_address_line_1;

        return $this;
    }

    public function getShippingAddressLine2(): ?string
    {
        return $this->shipping_address_line_2;
    }

    public function setShippingAddressLine2(?string $shipping_address_line_2): static
    {
        $this->shipping_address_line_2 = $shipping_address_line_2;

        return $this;
    }

    public function getShippingPostalCode(): ?string
    {
        return $this->shipping_postal_code;
    }

    public function setShippingPostalCode(?string $shipping_postal_code): static
    {
        $this->shipping_postal_code = $shipping_postal_code;

        return $this;
    }

    public function getShippingCity(): ?string
    {
        return $this->shipping_city;
    }

    public function setShippingCity(?string $shipping_city): static
    {
        $this->shipping_city = $shipping_city;

        return $this;
    }

    public function getShippingCountry(): ?string
    {
        return $this->shipping_country;
    }

    public function setShippingCountry(?string $shipping_country): static
    {
        $this->shipping_country = $shipping_country;

        return $this;
    }

    public function getShippingPhoneNumber(): ?string
    {
        return $this->shipping_phone_number;
    }

    public function setShippingPhoneNumber(?string $shipping_phone_number): static
    {
        $this->shipping_phone_number = $shipping_phone_number;

        return $this;
    }

    public function getRelayPointCode(): ?string
    {
        return $this->relay_point_code;
    }

    public function setRelayPointCode(?string $relay_point_code): self
    {
        $this->relay_point_code = $relay_point_code;
        return $this;
    }

    public function getRelayPointName(): ?string
    {
        return $this->relay_point_name;
    }

    public function setRelayPointName(?string $relay_point_name): self
    {
        $this->relay_point_name = $relay_point_name;
        return $this;
    }

    public function getRelayPointAddress(): ?string
    {
        return $this->relay_point_address;
    }

    public function setRelayPointAddress(?string $relay_point_address): self
    {
        $this->relay_point_address = $relay_point_address;
        return $this;
    }

    public function getRelayPointPostalCode(): ?string
    {
        return $this->relay_point_postal_code;
    }

    public function setRelayPointPostalCode(?string $relay_point_postal_code): self
    {
        $this->relay_point_postal_code = $relay_point_postal_code;
        return $this;
    }

    public function getRelayPointCity(): ?string
    {
        return $this->relay_point_city;
    }

    public function setRelayPointCity(?string $relay_point_city): self
    {
        $this->relay_point_city = $relay_point_city;
        return $this;
    }

    public function getRelayPointCountry(): ?string
    {
        return $this->relay_point_country;
    }

    public function setRelayPointCountry(?string $relay_point_country): self
    {
        $this->relay_point_country = $relay_point_country;
        return $this;
    }

    public function getShippingMethodSelected(): ?ShippingMethod
    {
        return $this->shipping_method_selected;
    }

    public function setShippingMethodSelected(?ShippingMethod $shipping_method_selected): self
    {
        $this->shipping_method_selected = $shipping_method_selected;
        return $this;
    }
   

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    public function hasShippingAddress(): bool
    {
        return !empty(trim($this->shipping_firstname ?? ''))
            && !empty(trim($this->shipping_lastname ?? ''))
            && !empty(trim($this->shipping_address_line_1 ?? ''))
            && !empty(trim($this->shipping_postal_code ?? ''))
            && !empty(trim($this->shipping_city ?? ''));
    }

    public function hasRelayShippingAddress(): bool
    {
        return !empty(trim($this->shipping_firstname ?? ''))
            && !empty(trim($this->shipping_lastname ?? ''))
            && !empty(trim($this->relay_point_code ?? ''))
            && !empty(trim($this->relay_point_name ?? ''))
            && !empty(trim($this->relay_point_address ?? ''))
            && !empty(trim($this->relay_point_postal_code ?? ''))
            && !empty(trim($this->relay_point_city ?? ''))
            && !empty(trim($this->relay_point_country ?? ''));

           

    }

}