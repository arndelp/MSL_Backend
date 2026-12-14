<?php

namespace App\Orders\UI\Controller;

use App\Orders\Application\UseCase\GetShippingOptions;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Bundle\SecurityBundle\Security;

final class GetShippingOptionsController
{
    public function __construct(
        private GetShippingOptions $getShippingOptions,
        private Security $security
    ) {
    }

    
    public function __invoke(Request $request): JsonResponse
    {
        $user = $this->security->getUser();

        if (!$user) {
            return new JsonResponse([
                'message' => 'Vous devez être connecté.',
            ], 401);
        }

        try {
            $data = $request->toArray();

            $items = $data['items'] ?? [];

            $options = $this->getShippingOptions->execute($items);

            return new JsonResponse([
                'success' => true,
                'sellers' => $options,
            ]);

        } catch (BadRequestHttpException $e) {

            return new JsonResponse([
                'success' => false,
                'message' => 'Données de requête invalides.',
            ], 400);

        } catch (\InvalidArgumentException $e) {

            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);

        } catch (\DomainException $e) {

            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
