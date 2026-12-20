<?php

namespace App\SellerPayments\Infrastructure\Repository;

use App\SellerPayments\Domain\Entity\Shipment;
use App\SellerPayments\Domain\Repository\ShipmentRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ShipmentRepository extends ServiceEntityRepository implements ShipmentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Shipment::class);
    }

    public function save(Shipment $shipment): void
    {
        $em = $this->getEntityManager();
        $em->persist($shipment);
        $em->flush();
    }

  


}