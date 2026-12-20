<?php

namespace App\SellerPayments\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ShipmentRelayAddressDTO
{
    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $shipping_firstname = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $shipping_lastname = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $shipping_phone_number = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $relay_point_code = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $relay_point_name = null;
        
    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 255)]
    public ?string $relay_point_address = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 20)]
    public ?string $relay_point_postal_code = null;    

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 100)]
    public ?string $relay_point_city = null;    

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(max: 2)]
    public ?string $relay_point_country = null;



    public function __construct(
        ?string $shipping_firstname = null,
        ?string $shipping_lastname = null,
        ?string $shipping_phone_number = null,
        ?string $relay_point_code = null,
        ?string $relay_point_name = null,
        ?string $relay_point_address = null,
        ?string $relay_point_postal_code = null,
        ?string $relay_point_city = null,
        ?string $relay_point_country = null,          
       
    ) {
        $this->shipping_firstname = $shipping_firstname;
        $this->shipping_lastname = $shipping_lastname;
        $this->shipping_phone_number = $shipping_phone_number;
        $this->relay_point_code = $relay_point_code;
        $this->relay_point_name = $relay_point_name;
        $this->relay_point_address = $relay_point_address;
        $this->relay_point_postal_code = $relay_point_postal_code;
        $this->relay_point_city = $relay_point_city;
        $this->relay_point_country = $relay_point_country; 
    }
}