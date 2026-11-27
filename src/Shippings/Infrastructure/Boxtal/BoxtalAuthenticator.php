<?php

namespace App\Shippings\Infrastructure\Boxtal;

use Symfony\Contracts\HttpClient\HttpClientInterface;


class BoxtalAuthenticator
{
    public function __construct(
        private HttpClientInterface $client,
        private string $accessKey,
        private string $secretKey,
        private string $authUrl,
    ) {
    }

    public function getAccessToken(): array
    {
        //Encodage des identifiants (demandé dans la doc Boxtal)
        $credentials = base64_encode(
            $this->accessKey . ':' . $this->secretKey
        );
        //Requète http par le HttpClientInterface (doc Symfony)
        $response = $this->client->request(
            'POST',
            $this->authUrl,
            [
                'headers' => [
                    'Authorization' => 'Basic ' . $credentials,
                    'Accept' => 'application/json',
                ],
                'body' => '',
            ]
        );
        
        //Convertir la réponse JSON en tableau PHP
        $data = $response->toArray(false);

        

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(
                'Erreur authentification Boxtal : ' .
                ($data['messages'][0]['text'] ?? 'Erreur inconnue')
            );
        }

        if (empty($data['accessToken'])) {
            throw new \RuntimeException(
                'Boxtal n\'a pas retourné de token valide.'
            );
        }

        return $data;
    }
}