<?php

declare(strict_types=1);

namespace App\Integration\DaData;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class DaDataClient
{
    private const API_URL = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/findById/party';
    
    private Client $httpClient;
    private string $apiKey;
    private string $secretKey;

    public function __construct(string $apiKey, string $secretKey)
    {
        $this->apiKey = $apiKey;
        $this->secretKey = $secretKey;
        $this->httpClient = new Client([
            'timeout' => 5.0,
        ]);
    }

    public function findByInn(string $inn): ?array
    {
        try {
            $response = $this->httpClient->post(self::API_URL, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Token ' . $this->apiKey,
                ],
                'json' => [
                    'query' => $inn,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['suggestions'][0])) {
                return $data['suggestions'][0];
            }

            return null;
        } catch (GuzzleException $e) {
            error_log('DaData API Error: ' . $e->getMessage());
            return null;
        }
    }
}