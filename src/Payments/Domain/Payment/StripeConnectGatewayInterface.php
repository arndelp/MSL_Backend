<?php

namespace App\Payments\Domain\Payment;

use App\Users\Domain\Entity\User;


interface StripeConnectGatewayInterface
{
    //Création d'un compte Connect pour un vendeur
    public function createAccount(User $user): string;

    //Création d'un lien de onboarding pour un vendeur
    public function createOnboardingLink(
        string $stripeConnectAccountId,
        string $refreshUrl,
        string $returnUrl
    ): string;

    //Vérification que le compte Connect est fonctionnel
    public function isAccountOnboarded(
        string $stripeConnectAccountId
    ): bool;

    //Création du tranfert vers le compte client
    public function createTransfer(
        int $amount,
        string $currency,
        string $stripeConnectAccountId,
        string $paymentIntentId,
        string $idempotencyKey
    ): string;

   // Remboursement de l'acheteur
   // */ @return array{id: string, status: string} */
    public function createRefund(
        string $paymentIntentId,
        int $amount,
        string $idempotencyKey
    ): array;

    // Reprise du transfert vendeur
    public function reverseTransfer(
        string $transferId,
        int $amount,
        string $idempotencyKey
    ): string;

    // @return array{id: string, status: string} */
    public function retrieveRefund(string $stripeRefundId): array;

}