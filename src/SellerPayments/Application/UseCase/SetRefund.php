<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Service\SellerNotificationMailerInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use App\SellerPayments\Domain\Repository\ClaimMessageRepositoryInterface;
use App\SellerPayments\Domain\Repository\ClaimRepositoryInterface;
use App\SellerPayments\Application\Mapper\ClaimMessageMapper;
use App\SellerPayments\Application\DTO\ClaimMessageDTO;
use App\SellerPayments\Application\DTO\RefundAmountDTO;
use App\SellerPayments\Application\Mapper\RefundAmountMapper;
use App\Enum\RefundStatus;
use Symfony\Bundle\SecurityBundle\Security;
use App\Users\Domain\Entity\User;
use App\BackUsers\Domain\Entity\BackUser;

final class SetRefund
{
    public function __construct(
        private ClaimMessageMapper $claimMessageMapper,
        private RefundAmountMapper $refundAmountMapper,
        private ClaimMessageRepositoryInterface $claimMessageRepository,
        private ClaimRepositoryInterface $claimRepository,
        private RefundRepositoryInterface $repository,
        private SellerNotificationMailerInterface $mailer,
        private Security $security,
        
    ) {}


    public function execute(ClaimMessageDTO $claimMessageDTO, RefundAmountDTO $refundAmountDTO, int $id): void
    {
        //Récupération du remboursement existant
        $refund = $this->repository->findById($id);       

        if (!$refund) {
            throw new \InvalidArgumentException('Remboursement introuvable.');
        }           

        // Vérification de l'administrateur
        $admin = $this->security->getUser();

        if (!$admin instanceof BackUser) {
            throw new \RuntimeException('Administrateur non identifié.');
        }

         //Récupération des montants
        $refund->setSellerRefundAmount($refundAmountDTO->sellerRefundAmount);
        $refund->setPlatformContribution($refundAmountDTO->contributionPlatform);

        $refund->setTotalRefundAmount(($refundAmountDTO->sellerRefundAmount)+($refundAmountDTO->contributionPlatform));

        $refund->setAdminComment($claimMessageDTO->message); //Ajout du message admin

        //Changement du status
        $refund->setStatus(RefundStatus::CONFIRMED); 

         // Création du message
        $claimMessage = $this->claimMessageMapper->toEntity($claimMessageDTO);

        $claimMessage->setBackAuthor($admin);
        $claimMessage->setCreatedAt(
            new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'))
        );
        $claimMessage->setIsRead(false);
        $claimMessage->setClaim($refund->getClaim());


        // Enregistrements
        $this->repository->save($refund);
        $this->claimMessageRepository->save($claimMessage);

       

        // Notification au vendeur et à l'acheteur  
        
        $claim = $refund->getClaim();

        try {
            $this->mailer->sendRefundConfirmedSellerEmail($claim,$refund);
        } catch (\Throwable $e) {
            error_log('Error sending seller email: ' . $e->getMessage());
        }

        try {
            $this->mailer->sendRefundConfirmedBuyerEmail($claim,$refund);
        } catch (\Throwable $e) {
            error_log('Error sending buyer email: ' . $e->getMessage());
        }
    }

}