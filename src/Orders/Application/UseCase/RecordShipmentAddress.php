<?php

namespace App\Orders\Application\UseCase;

use App\Orders\Domain\Entity\Order;
use App\Orders\Domain\Repository\OrderRepositoryInterface;
use App\Enum\ShippingMethod;
use App\Enum\SellerPaymentStatus;

final class RecordShipmentAddress
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository
    ) {
    }

    public function execute(Order $order): void
    {
        foreach ($order->getSellerPayments() as $sellerPayment) {

            $shipment = $sellerPayment->getShipment();

            if (!$shipment) {
                throw new \RuntimeException(
                    'Expédition introuvable pour un vendeur.'
                );
            }

            $shippingMethod = $shipment->getShippingMethodSelected();

            if (!$shippingMethod) {
                throw new \RuntimeException(
                    'Aucun mode de livraison sélectionné.'
                );
            }

            // Livraison à domicile : Colissimo
            if ($shippingMethod === ShippingMethod::COLISSIMO_HOME) {

                if (!$shipment->hasShippingAddress()) {
                    $shipment
                        ->setShippingFirstname($order->getShippingFirstname())
                        ->setShippingLastname($order->getShippingLastname())
                        ->setShippingAddressLine1($order->getShippingAddressLine1())
                        ->setShippingAddressLine2($order->getShippingAddressLine2())
                        ->setShippingPostalCode($order->getShippingPostalCode())
                        ->setShippingCity($order->getShippingCity())
                        ->setShippingCountry($order->getShippingCountry())
                        ->setShippingPhoneNumber($order->getShippingPhoneNumber());
                }
            }

            // Livraison en point relais : Mondial Relay
            elseif ($shippingMethod === ShippingMethod::MONDIAL_RELAY) {

                if (!$shipment->hasRelayShippingAddress()) {
                    $shipment
                        ->setShippingFirstname($order->getShippingFirstname())
                        ->setShippingLastname($order->getShippingLastname())
                        ->setShippingPhoneNumber($order->getShippingPhoneNumber())
                        ->setRelayPointCode($order->getRelayPointCode())
                        ->setRelayPointName($order->getRelayPointName())
                        ->setRelayPointAddress($order->getRelayPointAddress())
                        ->setRelayPointPostalCode($order->getRelayPointPostalCode())
                        ->setRelayPointCity($order->getRelayPointCity())
                        ->setRelayPointCountry($order->getRelayPointCountry());
                }
            }

            else {
                throw new \RuntimeException(
                    'Mode de livraison non pris en charge.'
                );
            }

            $shipment->setUpdatedAt(new \DateTimeImmutable());

            // Vérification finale avec les méthodes de Shipment
            if (
                $shippingMethod === ShippingMethod::COLISSIMO_HOME
                && !$shipment->hasShippingAddress()
            ) {
                throw new \RuntimeException(
                    'L’adresse de livraison à domicile est invalide.'
                );
            }

            if (
                $shippingMethod === ShippingMethod::MONDIAL_RELAY
                && !$shipment->hasRelayShippingAddress()
            ) {
                throw new \RuntimeException(
                    'L’adresse du point relais est invalide.'
                );
            }

        //     //changement de status du SP
        //     $sellerPayment->setStatus(SellerPaymentStatus::WAITING_SELLER_CONFIRMATION);
        }

        // Sauvegarde des modifications
        $this->orderRepository->save($order);
    }
}