<?php

namespace App\Payments\UI\Controller;

use App\Payments\Application\UseCase\CreateOrderStripeSession;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Psr\Log\LoggerInterface;

// Création de la session de paiement de l'acheteur.

final class StripeCheckoutController extends AbstractController
{
    public function createSession(
        int $id,
        CreateOrderStripeSession $createOrderStripeSession,
        LoggerInterface $logger,
    ): JsonResponse {


       // Création de la session de paiement 
        try {
            $result = $createOrderStripeSession->execute($id);

            return new JsonResponse([
                'success' => true,
                'url' => $result['url'],
            ], 200);

        } catch (\RuntimeException $e) {

            $logger->warning('Création session Stripe refusée', [
                'orderId' => $id,
                'message' => $e->getMessage(),
            ]);

            return new JsonResponse([
                'error' => $e->getMessage(),
            ], 400);

        } catch (\Throwable $e) {

            $logger->error('Erreur création session Stripe', [
                'orderId' => $id,
                'message' => $e->getMessage(),
            ]);

            return new JsonResponse([
                'error' => 'Impossible de créer la session de paiement.',
            ], 500);
        }
    }
}
