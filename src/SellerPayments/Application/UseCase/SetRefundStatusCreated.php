<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use App\Enum\RefundStatus;
use Symfony\Bundle\SecurityBundle\Security;
use App\BackUsers\Domain\Entity\BackUser;

final class SetRefundStatusCreated
{
    public function __construct(       
        private RefundRepositoryInterface $repository,        
        private Security $security,        
    ) {}


    public function execute(int $id): void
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

        //Changement du status
        $refund->setStatus(RefundStatus::CREATED); 



        // Enregistrements
        $this->repository->save($refund);
      

       

   
    }

}