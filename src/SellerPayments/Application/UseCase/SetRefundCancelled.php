<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Service\SellerNotificationMailerInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use App\SellerPayments\Domain\Repository\ClaimMessageRepositoryInterface;
use App\SellerPayments\Domain\Repository\ClaimRepositoryInterface;
use App\SellerPayments\Application\Mapper\ClaimMessageMapper;
use App\SellerPayments\Application\DTO\ClaimMessageDTO;
use App\Enum\RefundStatus;
use Symfony\Bundle\SecurityBundle\Security;
use App\Users\Domain\Entity\User;
use App\BackUsers\Domain\Entity\BackUser;

final class SetRefundCancelled
{
    public function __construct(
        private ClaimMessageMapper $claimMessageMapper,
        private ClaimMessageRepositoryInterface $claimMessageRepository,
        private ClaimRepositoryInterface $claimRepository,
        private RefundRepositoryInterface $repository,
        private SellerNotificationMailerInterface $mailer,
        private Security $security,
    ) {}

    public function execute(ClaimMessageDTO $dto, int $id): void
    {
        //Changement de status de Refund
        $refund = $this->repository->findById($id);

        if (!$refund) {
            throw new \InvalidArgumentException('Remboursement introuvable.');
        }

        $refund->setStatus(RefundStatus::CANCELLED);       

        // Récupération de l'administrateur connecté
        $admin = $this->security->getUser();

        if (!$admin instanceof BackUser) {
            throw new \RuntimeException('Administrateur non identifié.');
        }

        // Enregistrement du claimMessage d'explication (ou autre) Admin
        $claimMessage = $this->claimMessageMapper->toEntity($dto);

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
            $this->mailer->sendRefundRejectedSellerEmail($claim,$refund);
        } catch (\Throwable $e) {
            error_log('Error sending seller email: ' . $e->getMessage());
        }

        try {
            $this->mailer->sendRefundRejectedBuyerEmail($claim,$refund);
        } catch (\Throwable $e) {
            error_log('Error sending buyer email: ' . $e->getMessage());
        }

        
    }
}