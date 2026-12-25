<?php

namespace App\Payments\Application\UseCase;

use App\Orders\Domain\Repository\OrderRepositoryInterface;
use App\Payments\Application\UseCase\CreateStripeSession;
use Symfony\Bundle\SecurityBundle\Security;
use App\Orders\Application\UseCase\RecordShipmentAddress;

final class CreateOrderStripeSession
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private CreateStripeSession $createStripeSession,
        private RecordShipmentAddress $recordShipmentAddress,
        private Security $security,
    ) {
    }

    public function execute(int $orderId): array
    {
        // 1. Récupération de l'acheteur connecté
        $buyer = $this->security->getUser();

        if (!$buyer) {
            throw new \RuntimeException('Utilisateur non authentifié.');
        }

        // 2. Récupération de la commande
        $order = $this->orderRepository->findById($orderId);

        if (!$order) {
            throw new \RuntimeException('Commande introuvable.');
        }

        // 3. Vérification que la commande appartient à l'acheteur
        if ($order->getUserId()?->getId() !== $buyer->getId()) {
            throw new \RuntimeException('Accès à cette commande refusé.');
        }

        // 4. Vérification du montant
        $totalAmount = (int) $order->getTotalAmount();

        if ($totalAmount <= 0) {
            throw new \RuntimeException('Le montant de la commande est invalide.');
        }

        // 5. Enregistrement des adresses dans les Shipment
        $this->recordShipmentAddress->execute($order);
        

        // 6. Création de la session Stripe
        $session = $this->createStripeSession->execute($order);

        // 7. Enregistrement des identifiants Stripe
        $order->setStripeSessionId($session['stripe_session_id']);
        $order->setStripePaymentIntentId(
            $session['stripe_payment_intent_id']
        );

        $this->orderRepository->save($order);

        // 8. Retour de l'URL de paiement
        return [
            'url' => $session['url'],
        ];
    }
}
