<?php

declare(strict_types=1);

namespace App\Integration\DaData;

use App\Service\Cache\CacheInterface;

/**
 * Adapter паттерн: адаптирует интерфейс DaDataClient к InnValidatorInterface
 */
class DaDataAdapter implements InnValidatorInterface
{
    private DaDataClient $client;
    private CacheInterface $cache;
    private int $cacheTtl = 86400; // 24 часа

    public function __construct(DaDataClient $client, CacheInterface $cache)
    {
        $this->client = $client;
        $this->cache = $cache;
    }

    public function validate(string $inn): bool
    {
        $cacheKey = "inn_validate_{$inn}";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return (bool)$cached;
        }

        $data = $this->client->findByInn($inn);
        $isValid = $data !== null;

        $this->cache->set($cacheKey, $isValid, $this->cacheTtl);

        return $isValid;
    }

    public function getCompanyInfo(string $inn): ?array
    {
        $cacheKey = "inn_info_{$inn}";
        
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $data = $this->client->findByInn($inn);

        if ($data === null) {
            return null;
        }

        $result = [
            'inn' => $data['data']['inn'] ?? '',
            'name' => $data['value'] ?? '',
            'full_name' => $data['data']['name']['full_with_opf'] ?? '',
            'address' => $data['data']['address']['value'] ?? '',
        ];

        $this->cache->set($cacheKey, $result, $this->cacheTtl);

        return $result;
    }
}