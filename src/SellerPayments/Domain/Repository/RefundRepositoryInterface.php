<?php

namespace App\SellerPayments\Domain\Repository;

use App\SellerPayments\Domain\Entity\Refund;
use App\SellerPayments\Domain\Entity\SellerPayment;
use App\Orders\Domain\Entity\Order;

interface RefundRepositoryInterface
{
    public function save(Refund $refund): void;

    public function findById(int $id): ?Refund;

    public function remove(Refund $refund): void;

    public function findAllNewRefundRequests(): array;

    public function findAllRefundConfirmed(): array;

    public function findAllRefundCancelled(): array;

    public function findByStripeRefundId(string $stripeRefundId): ?Refund;

    // Total déjà remboursé à l'acheteur pour un SellerPayment
    public function getTotalCustomerRefundedForSellerPayment(
        SellerPayment $sellerPayment,
        ?int $excludeRefundId = null
    ): int;

    // Total déjà récupéré sur le compte Stripe du vendeur
    public function getTotalSellerReversedForSellerPayment(
        SellerPayment $sellerPayment,
        ?int $excludeRefundId = null
    ): int;

    // Total déjà remboursé à l'acheteur sur toute la commande
    public function getTotalCustomerRefundedForOrder(
        Order $order,
        ?int $excludeRefundId = null
    ): int;

    public function getTotalSellerRefundedBeforeTransfer(
        SellerPayment $sellerPayment
    ): int;


}