<?php

namespace App\Shippings\Infrastructure\Boxtal;

use App\Shippings\Infrastructure\Boxtal\BoxtalAuthenticator;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class AuthBoxtalCacheProvider
{
    public function __construct(
        private CacheInterface $cache, //pour lire et écrire dans le cache
        private BoxtalAuthenticator $boxtalAuthenticator,
    ) {
    }

    public function getToken(): string
    {
        return $this->cache->get(
            'boxtal_token',
            function (ItemInterface $item): string {

                $token = $this->boxtalAuthenticator->getAccessToken();

                $item->expiresAfter($token['expiresIn'] - 60); //60 minutes

                return $token['accessToken'];
            }
            //Si le token existe dans le cache, on le récupère, sinon on le récupère avec la méthode getAccessToken() de BoxtalAuthenticator
            //On met un délai de 60 secondes
        );
    }
}
