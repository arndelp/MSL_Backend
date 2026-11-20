<?php

namespace App\SellerPayments\Infrastructure\Repository;

use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\Orders\Domain\Entity\Order;
use App\SellerPayments\Domain\Repository\RefundRepositoryInterface;
use App\Enum\RefundStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class RefundRepository extends ServiceEntityRepository implements RefundRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Refund::class);
    }

    public function save(Refund $refund): void
    {
        $em = $this->getEntityManager();
        $em->persist($refund);
        $em->flush();
    }

    public function findById(int $id): ?Refund
    {
        return $this->find($id);
    }

    public function remove(Refund $refund): void
    {
        $em = $this->getEntityManager();
        $em->remove($refund);
        $em->flush();
    }

    public function findAllNewRefundRequests(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :status')
            ->setParameter('status', RefundStatus::CREATED)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllRefundConfirmed(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :status1')
            ->orWhere('r.status = :status2')
            ->setParameter('status1', RefundStatus::CONFIRMED)
            ->setParameter('status2', RefundStatus::SUCCEEDED)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllRefundCancelled(): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.status = :status')
            ->setParameter('status', RefundStatus::CANCELLED)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStripeRefundId(string $stripeRefundId): ?Refund
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.stripeRefundId = :stripeRefundId')
            ->setParameter('stripeRefundId', $stripeRefundId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Total remboursé à l'acheteur pour un SellerPayment.
     */
    public function getTotalCustomerRefundedForSellerPayment(
        SellerPayment $sellerPayment,
        ?int $excludeRefundId = null
    ): int {
        $qb = $this->createQueryBuilder('r')
            ->select('SUM(r.totalRefundAmount)')
            ->where('r.sellerPayment = :sellerPayment')
            ->andWhere(
                '(r.status = :confirmed
                OR r.status = :processing
                OR r.status = :succeeded)'
            )
            ->setParameter('sellerPayment', $sellerPayment)
            ->setParameter('confirmed', RefundStatus::CONFIRMED)
            ->setParameter('processing', RefundStatus::PROCESSING)
            ->setParameter('succeeded', RefundStatus::SUCCEEDED);

        if ($excludeRefundId !== null) {
            $qb->andWhere('r.id != :excludeRefundId')
                ->setParameter('excludeRefundId', $excludeRefundId);
        }

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    /**
     * Total récupéré sur le compte Stripe du vendeur.
     */
    public function getTotalSellerReversedForSellerPayment(
        SellerPayment $sellerPayment,
        ?int $excludeRefundId = null
    ): int {
        $qb = $this->createQueryBuilder('r')
            ->select('SUM(r.sellerRefundAmount)')
            ->where('r.sellerPayment = :sellerPayment')
            ->andWhere(
                '(r.status = :confirmed
                OR r.status = :processing
                OR r.status = :succeeded)'
            )
            ->setParameter('sellerPayment', $sellerPayment)
            ->setParameter('confirmed', RefundStatus::CONFIRMED)
            ->setParameter('processing', RefundStatus::PROCESSING)
            ->setParameter('succeeded', RefundStatus::SUCCEEDED);

        if ($excludeRefundId !== null) {
            $qb->andWhere('r.id != :excludeRefundId')
                ->setParameter('excludeRefundId', $excludeRefundId);
        }

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    /**
     * Total remboursé à l'acheteur pour toute la commande.
     */
    public function getTotalCustomerRefundedForOrder(
        Order $order,
        ?int $excludeRefundId = null
    ): int {
        $qb = $this->createQueryBuilder('r')
            ->select('SUM(r.totalRefundAmount)')
            ->innerJoin('r.sellerPayment', 'sp')
            ->where('sp.order = :order')
            ->andWhere(
                '(r.status = :confirmed
                OR r.status = :processing
                OR r.status = :succeeded)'
            )
            ->setParameter('order', $order)
            ->setParameter('confirmed', RefundStatus::CONFIRMED)
            ->setParameter('processing', RefundStatus::PROCESSING)
            ->setParameter('succeeded', RefundStatus::SUCCEEDED);

        if ($excludeRefundId !== null) {
            $qb->andWhere('r.id != :excludeRefundId')
                ->setParameter('excludeRefundId', $excludeRefundId);
        }

        return (int) ($qb->getQuery()->getSingleScalarResult() ?? 0);
    }

    public function getTotalSellerRefundedBeforeTransfer(
        SellerPayment $sellerPayment
    ): int {

        $result = $this->createQueryBuilder('r')
            ->select('SUM(r.sellerRefundAmount)')
            ->where('r.sellerPayment = :sellerPayment')
            ->andWhere('r.stripeRefundId IS NOT NULL')
            ->andWhere('r.stripeTransferReversalId IS NULL')
            ->setParameter('sellerPayment', $sellerPayment)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }


}