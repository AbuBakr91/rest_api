<?php

declare(strict_types=1);

namespace App\Integration\DaData;

/**
 * Strategy паттерн: определяет интерфейс для различных стратегий валидации
 */
interface ValidationStrategy
{
    public function validate(string $value): bool;
}