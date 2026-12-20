<?php

namespace App\SellerPayments\Domain\Repository;

use App\SellerPayments\Domain\Entity\SellerPayment;
use App\Users\Domain\Entity\User;
use App\Orders\Domain\Entity\Order;

interface SellerPaymentRepositoryInterface 
{
    public function findBySellerAndStatusWSC(User $seller): array;

    public function findBySellerAndStatusConfirmed(User $seller): array;

    public function findSPBySellerAndStatusShipped(User $seller): array;

    public function findSPBySellerAndStatusDelivered(User $seller): array;

    public function findById(int $id): ?SellerPayment;

    public function findConfirmationTokenById(int $id, string $confirmationToken): ?SellerPayment;

    public function save(SellerPayment  $sellerPayment): void;

    public function hasPendingSellerPayments(Order $order): bool;

    public function findExpiredSellerPayments(\DateTimeImmutable $now ): array;

    public function findByBuyerAndStatusDelivered(User $buyer): array;

    public function findByOrderAndSeller($orderId, $sellerId): ?SellerPayment;
}