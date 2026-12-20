<?php

namespace App\Shippings\UI\Controller;

use App\Shippings\Infrastructure\Boxtal\AuthBoxtalCacheProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;



final class BoxtalTestAuthController extends AbstractController
{
    public function testAuthBoxtal(
        AuthBoxtalCacheProvider $cacheProvider
    ): JsonResponse {

    $token = $cacheProvider->getToken();

    return $this->json([
        'success' => true,
        'accessToken' => $token,
    ]);
}
}