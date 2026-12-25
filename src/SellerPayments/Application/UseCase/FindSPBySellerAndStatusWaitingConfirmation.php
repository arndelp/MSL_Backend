<?php

namespace App\SellerPayments\Application\UseCase;

use App\SellerPayments\Domain\Repository\SellerPaymentRepositoryInterface;

final class FindSPBySellerAndStatusWaitingConfirmation
{
    public function __construct(
        private SellerPaymentRepositoryInterface $repository,
    ) {}

    public function execute($seller): array
    {
        $items = $this->repository->findBySellerAndStatusWSC($seller);

        $data = array_map(function ($item) use ($seller) {

            $dataAddress = [
                'shippingFirstname' => $item->getShipment()?->getShippingFirstname(),
                'shippingLastname' => $item->getShipment()?->getShippingLastname(),
                'shippingAddressLine1' => $item->getShipment()?->getShippingAddressLine1(),
                'shippingAddressLine2' => $item->getShipment()?->getShippingAddressLine2(),
                'shippingPostalCode' => $item->getShipment()?->getShippingPostalCode(),
                'shippingCity' => $item->getShipment()?->getShippingCity(),
                'shippingCountry' => $item->getShipment()?->getShippingCountry(),
                'relayPointCode' => $item->getShipment()?->getRelayPointCode(),
                'relayPointName' => $item->getShipment()?->getRelayPointName(),
                'relayPointAddress' => $item->getShipment()?->getRelayPointAddress(),
                'relayPointPostalCode' => $item->getShipment()?->getRelayPointPostalCode(),
                'relayPointCity' => $item->getShipment()?->getRelayPointCity(),
                'relayPointCountry' => $item->getShipment()?->getRelayPointCountry(),
                'createdAt' => $item->getCreatedAt()?->format('d-m-Y'),
                'confirmationToken' => $item->getConfirmationToken(),
                'paymentNumber' => $item->getPaymentNumber(),
                'shippingMethod' => $item->getShipment()?->getShippingMethodSelected()?->value,
            ];

            // Supprime uniquement les valeurs null
            $dataAddress = array_filter(
                $dataAddress,
                static fn($value) => $value !== null
            );

            return [
                'id' => $item->getId(),

                'books' => $item->getOrder()->getOrderItems()
                    ->filter(
                        fn($orderItem) => $orderItem->getSeller()?->getId() === $seller->getId()
                    )
                    ->map(fn($orderItem) => [
                        'title' => $orderItem->getBook()->getTitle(),
                        'quantity' => $orderItem->getQuantity(),
                        'format' => $orderItem->getBook()->getFormat()?->value,
                        'coverUrl' => $orderItem->getBook()->getCoverUrl(),
                    ])
                    ->toArray(),

                ...$dataAddress,
            ];

        }, $items);

        return $data;
    }
}