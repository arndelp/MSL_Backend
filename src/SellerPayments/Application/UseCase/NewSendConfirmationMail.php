<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Entity\SellerPayment;
use App\SellerPayments\Domain\Service\SellerNotificationMailerInterface;

final class NewSendConfirmationMail
{
    public function __construct(
        private SellerNotificationMailerInterface $mailer,
    ) {}

    public function execute(SellerPayment $sellerPayment): void
    {
       $this->mailer->sendOrderConfirmation($sellerPayment);
    }
}