<?php

namespace App\Orders\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class OrderHomeAddressDTO
{
    

    

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(
        max: 255,
        maxMessage: "Le nom ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_lastname = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(
        max: 255,
        maxMessage: "Le prénom ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_firstname = null;   

   

    #[Assert\Length(
        max: 255,
        maxMessage: "L'adresse de livraison ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_address_line_1 = null;
   
    #[Assert\Length(
        max: 255,
        maxMessage: "L'adresse de livraison ne peut pas dépasser {{ limit }} caractères."
    )]    
    public ?string $shipping_address_line_2 = null;

    #[Assert\NotBlank(message: "Le code postal est obligatoire.")]
    #[Assert\Length(
        max: 20,
        maxMessage: "Le code postal ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_postal_code = null;

    #[Assert\NotBlank(message: "La ville est obligatoire.")]
    #[Assert\Length(
        max: 100,
        maxMessage: "La ville ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_city = null;

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(
        max: 30,
        maxMessage: "Le numéro de téléphone ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_phone_number = null;

    #[Assert\NotBlank(message: "Le pays est obligatoire.")]
    #[Assert\Length(
        max: 2,
        maxMessage: "Le code pays ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_country = "FR"; // Default to France


    public function __construct(
        ?string $shipping_firstname = null,
        ?string $shipping_lastname = null,        
        ?string $shipping_address_line_1 = null,
        ?string $shipping_address_line_2 = null,
        ?string $shipping_postal_code = null,
        ?string $shipping_city = null,
        ?string $shipping_phone_number = null,
        ?string $shipping_country = "FR",
       
       
    ) {
        $this->shipping_firstname = $shipping_firstname;
        $this->shipping_lastname = $shipping_lastname;        
        $this->shipping_address_line_1 = $shipping_address_line_1;
        $this->shipping_address_line_2 = $shipping_address_line_2;
        $this->shipping_postal_code = $shipping_postal_code;
        $this->shipping_city = $shipping_city;
        $this->shipping_phone_number = $shipping_phone_number;
        $this->shipping_country = $shipping_country;
       
        
    }
}