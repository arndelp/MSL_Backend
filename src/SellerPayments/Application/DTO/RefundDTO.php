<?php

namespace App\SellerPayments\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class RefundDTO
{
    #[Assert\NotBlank(message: 'Le paiement vendeur est obligatoire.')]
    #[Assert\Positive(message: 'Identifiant invalide.')]
    public ?int $sellerPaymentId = null;

    public ?int $claimId = null;

    #[Assert\NotBlank(message: 'Veuillez sélectionner un motif.')]
    #[Assert\Choice(choices: [
    'BOOK_NOT_RECEIVED',
    'DAMAGED_BOOK',
    'WRONG_BOOK',
    'DELIVERY_DELAY',
    'PRICE_PAYMENT_ISSUE',
    'RETURN_THE_BOOK',
    'OTHER'
])]
    public ?string $reason = null;

    #[Assert\NotBlank(message: 'Le montant est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^\d+$/',
        message: 'Le montant doit être exprimé en centimes.'
    )]
    #[Assert\Positive(message: 'Le montant doit être positif.')]
    public ?string $amount = null;

    #[Assert\NotBlank(message: 'Veuillez mentionner le type de remboursement')]
    public ?string $type = null;

}