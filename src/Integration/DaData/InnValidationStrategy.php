<?php

declare(strict_types=1);

namespace App\Integration\DaData;

/**
 * Strategy паттерн: конкретная стратегия валидации ИНН через DaData
 */
class InnValidationStrategy implements ValidationStrategy
{
    private InnValidatorInterface $validator;

    public function __construct(InnValidatorInterface $validator)
    {
        $this->validator = $validator;
    }

    public function validate(string $value): bool
    {
        // Базовая проверка формата ИНН
        if (!$this->isValidFormat($value)) {
            return false;
        }

        // Проверка через DaData
        return $this->validator->validate($value);
    }

    private function isValidFormat(string $inn): bool
    {
        // ИНН должен быть 10 или 12 цифр
        if (!preg_match('/^\d{10}$|^\d{12}$/', $inn)) {
            return false;
        }

        return true;
    }
}

