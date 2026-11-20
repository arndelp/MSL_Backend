<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Application\DTO\RefundDTO;
use App\SellerPayments\Application\Mapper\RefundMapper;
use App\SellerPayments\Domain\Repository\SellerPaymentRepositoryInterface;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use App\SellerPayments\Domain\Repository\ClaimRepositoryInterface;
use App\Users\Domain\Entity\User;
use App\Enum\RefundStatus;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\SellerPayments\Domain\Entity\Refund;

final class RecordRefundByApi
{
    public function __construct(
        private RefundMapper $refundMapper,
        private RefundRepositoryInterface $refundRepository,
        private SellerPaymentRepositoryInterface $sellerPaymentRepository,
        private ClaimRepositoryInterface $claimRepository,
    ) {}

    public function execute(RefundDTO $dto, User $user): Refund
    {
       
        $sellerPayment = $this->sellerPaymentRepository->findById($dto->sellerPaymentId);

        $claim = $this->claimRepository->findById($dto->claimId);
    

        if (!$sellerPayment) {
            throw new NotFoundHttpException(
                'Paiement vendeur introuvable.'
            );
        }

        // Vérifier que le paiement appartient bien au vendeur connecté.
        if ((int) $sellerPayment->getSeller()->getId() !== (int) $user->getId()) {
            throw new AccessDeniedException(
                'Vous ne pouvez pas demander un remboursement sur ce paiement.'
            );
        }

        // Création de l'entité.
        $refund = $this->refundMapper->toEntity($dto);

        if($claim){
            $refund->setClaim($claim);
        }
        $refund->setSellerPayment($sellerPayment);
        $refund->setCreatedBy($user);
        $refund->setPaymentNumber($sellerPayment->getPaymentNumber());
        $refund->setStatus(RefundStatus::CREATED);

        $this->refundRepository->save($refund);

        return $refund;
    }
}