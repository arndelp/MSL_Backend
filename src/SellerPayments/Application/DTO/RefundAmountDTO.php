<?php

namespace App\SellerPayments\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RefundAmountDTO
{
    #[Assert\Type(type: 'numeric', message: 'Le prix doit être un nombre.')]    
    #[Assert\NotBlank(message: 'Veuillez remplir ce champ.')]
    #[Assert\Range(min: 1, max: 20000, notInRangeMessage: 'Le prix doit être compris entre 1,00 EUR et 200,00 EUR.')]
    public ?string $sellerRefundAmount = null;

    #[Assert\Type(type: 'numeric', message: 'Le prix doit être un nombre.')]    
    #[Assert\NotBlank(message: 'Veuillez remplir ce champ.')]
    #[Assert\Range(min: 1, max: 20000, notInRangeMessage: 'Le prix doit être compris entre 1,00 EUR et 200,00 EUR.')]
    public ?string $platformContribution = null;

    public ?int $claimId = null;
}