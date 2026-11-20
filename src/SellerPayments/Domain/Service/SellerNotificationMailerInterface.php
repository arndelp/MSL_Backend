<?php

namespace App\SellerPayments\Domain\Service;

use App\SellerPayments\Domain\Entity\SellerPayment;
use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Entity\Claim;


interface SellerNotificationMailerInterface 
{
    public function sendOrderConfirmation(SellerPayment $sellerPayment): void;

    public function sendSellerPaymentConfirmationEmail(SellerPayment $sellerPayment): void;

    public function sendSellerPaymentCancellationEmail(SellerPayment $sellerPayment): void;

    public function sendRefundRejectedSellerEmail(Claim $claim, Refund $refund): void;

    public function sendRefundRejectedBuyerEmail(Claim $claim, Refund $refund): void;

    //public function sendYouHaveReceivedaMessageEmail(SellerPayment $sellerPayment): void;
   
}