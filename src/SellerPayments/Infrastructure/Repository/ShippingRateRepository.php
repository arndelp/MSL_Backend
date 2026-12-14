<?php

namespace App\SellerPayments\Infrastructure\Repository;

use App\SellerPayments\Domain\Entity\ShippingRate;
use App\SellerPayments\Domain\Repository\ShippingRateRepositoryInterface;
use App\Enum\ShippingMethod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ShippingRateRepository extends ServiceEntityRepository implements ShippingRateRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShippingRate::class);
    }

    public function save(ShippingRate $shippingRate): void
    {
        $em = $this->getEntityManager();
        $em->persist($shippingRate);
        $em->flush();
    }

    public function findRateForWeight(ShippingMethod $shippingMethod, int $totalWeight): ?ShippingRate 
    {
        return $this->createQueryBuilder('r')
            ->where('r.shipping_method = :method')
            ->andWhere('r.min_weight <= :weight')
            ->andWhere('r.max_weight >= :weight')
            ->setParameter('method', $shippingMethod)
            ->setParameter('weight', $totalWeight)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAll(): array
    {
        return $this->findBy([], ['shipping_method' => 'ASC', 'min_weight' => 'ASC']);
    }

    public function findById(int $id): ?ShippingRate
    {
        return $this->find($id);
    }

    public function delete(int $id): void
    {
        $shippingRate = $this->findById($id);
        if ($shippingRate) {
            $em = $this->getEntityManager();
            $em->remove($shippingRate);
            $em->flush();
        }
    }
}