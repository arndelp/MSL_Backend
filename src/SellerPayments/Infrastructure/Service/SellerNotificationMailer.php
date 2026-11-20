<?php

namespace App\SellerPayments\Infrastructure\Service;

use Symfony\Component\Mailer\MailerInterface;
use App\SellerPayments\Domain\Service\SellerNotificationMailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Entity\Claim;
use Symfony\Component\Mime\Address;
use Symfony\Component\DependencyInjection\Attribute\Autowire;


final class SellerNotificationMailer implements SellerNotificationMailerInterface
{
    public function __construct(
        private MailerInterface $mailer,   
        #[Autowire('%env(FRONTEND_URL)%')]
        private string $frontendUrl,
        #[Autowire('%env(APP_URL)%')]
        private string $appUrl,  
    ) {}

    public function sendOrderConfirmation(SellerPayment $sellerPayment): void
    {
        //logo car base d'email non encore créée
       $logoUrl = sprintf(
        '%s/logo/Logo.png',
        $this->appUrl,
       );

        $acceptUrl = sprintf(
            '%s/seller/sellerPayment/%d/%s/accept?confirmationToken=%s',
            $this->frontendUrl,
            $sellerPayment->getId(),
            $sellerPayment->getPaymentNumber(),
            $sellerPayment->getConfirmationToken()
        );

        $refuseUrl = sprintf(
            '%s/seller/sellerPayment/%d/%s/refuse?confirmationToken=%s',
            $this->frontendUrl,
            $sellerPayment->getId(),    
            $sellerPayment->getPaymentNumber(),       
            $sellerPayment->getConfirmationToken()
        );
       
        $email = (new TemplatedEmail())
            ->from(new Address('admin@monsalondulivre.fr', 'Monsalondulivre.fr'))
            ->to($sellerPayment->getSeller()->getEmail())
            ->subject('Nouvelle commande à confirmer')
            ->htmlTemplate('emails/ask_for_order_confirmation.html.twig')
            ->context([
                'sellerPayment' => $sellerPayment,
                'acceptUrl' => $acceptUrl,
                'refuseUrl' => $refuseUrl,
                'logoUrl' => $logoUrl,
            ]);       
     
        $this->mailer->send($email);     
    }


    public function sendSellerPaymentConfirmationEmail(SellerPayment $sellerPayment): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('admin@monsalondulivre.fr', 'Monsalondulivre.fr'))
            ->to($sellerPayment->getOrder()->getUserId()->getEmail())
            ->subject('Confirmation de votre commande')
            ->htmlTemplate('emails/seller_payment_confirmation.html.twig')
            ->context([
                'sellerPayment' => $sellerPayment,
            ]);

        $this->mailer->send($email);
    }

    public function sendSellerPaymentCancellationEmail(SellerPayment $sellerPayment): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('admin@monsalondulivre.fr', 'Monsalondulivre.fr'))
            ->to($sellerPayment->getOrder()->getUserId()->getEmail())
            ->subject('Annulation de votre commande')
            ->htmlTemplate('emails/seller_payment_cancellation.html.twig')
            ->context([
                'sellerPayment' => $sellerPayment,
            ]);
        $this->mailer->send($email);
    }

    public function sendRefundRejectedSellerEmail(Claim $claim, Refund $refund): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('admin@monsalondulivre.fr', 'Monsalondulivre.fr'))
            ->to($claim->getSeller()->getEmail())
            ->subject('Annulation de la demande de remboursement')
            ->htmlTemplate('emails/refund_rejected.html.twig')
            ->context([
                'claim' => $claim,
                'refund' => $refund,
            ]);
        $this->mailer->send($email);
    }

    public function sendRefundRejectedBuyerEmail(Claim $claim, Refund $refund): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('admin@monsalondulivre.fr', 'Monsalondulivre.fr'))
            ->to($claim->getBuyer()->getEmail())
            ->subject('Annulation de la demande de remboursement')
            ->htmlTemplate('emails/refund_rejected.html.twig')
            ->context([
                'claim' => $claim,
                'refund' => $refund,
            ]);
        $this->mailer->send($email);
    }

    
}