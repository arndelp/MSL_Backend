<?php

namespace App\Orders\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class OrderRelayAddressDTO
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

    #[Assert\NotBlank(message: "Vous devez remplir ce champ.")]
    #[Assert\Length(
        max: 30,
        maxMessage: "Le numéro de téléphone ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $shipping_phone_number = null;

    #[Assert\Length(
        max: 255,
        maxMessage: "L'adresse de livraison ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $relay_point_code = null;
   
    #[Assert\Length(
        max: 255,
        maxMessage: "L'adresse de livraison ne peut pas dépasser {{ limit }} caractères."
    )]    
    public ?string $relay_point_name = null;

    #[Assert\Length(
        max: 255,
        maxMessage: "L'adresse de livraison ne peut pas dépasser {{ limit }} caractères."
    )]    
    public ?string $relay_point_address = null;

    #[Assert\NotBlank(message: "Le code postal est obligatoire.")]
    #[Assert\Length(
        max: 20,
        maxMessage: "Le code postal ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $relay_point_postal_code = null;

    #[Assert\NotBlank(message: "La ville est obligatoire.")]
    #[Assert\Length(
        max: 100,
        maxMessage: "La ville ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $relay_point_city = null;

    #[Assert\NotBlank(message: "Le pays est obligatoire.")]
    #[Assert\Length(
        max: 2,
        maxMessage: "Le code pays ne peut pas dépasser {{ limit }} caractères."
    )]
    public ?string $relay_point_country = "FR"; // Default to France


    public function __construct(
        ?string $shipping_firstname = null,
        ?string $shipping_lastname = null,
        ?string $shipping_phone_number = null,
        ?string $relay_point_code = null,
        ?string $relay_point_name  = null,
        ?string $relay_point_address = null,
        ?string $relay_point_postal_code = null,
        ?string $relay_point_city = null,
        ?string $relay_point_country = "FR",
      
       
       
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