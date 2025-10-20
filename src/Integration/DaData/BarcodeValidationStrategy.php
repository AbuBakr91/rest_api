<?php

declare(strict_types=1);

namespace App\Integration\DaData;

/**
 * Strategy паттерн: конкретная стратегия валидации штрих-кода EAN-13
 */
class BarcodeValidationStrategy implements ValidationStrategy
{
    public function validate(string $value): bool
    {
        if (strlen($value) !== 13) {
            return false;
        }

        if (!ctype_digit($value)) {
            return false;
        }

        return $this->validateChecksum($value);
    }

    private function validateChecksum(string $barcode): bool
    {
        $sum = 0;
        
        for ($i = 0; $i < 12; $i++) {
            $digit = (int)$barcode[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        $checksum = (10 - ($sum % 10)) % 10;
        
        return $checksum === (int)$barcode[12];
    }
}