<?php

declare(strict_types=1);

namespace App\Integration\DaData;

interface InnValidatorInterface
{
    public function validate(string $inn): bool;
    
    public function getCompanyInfo(string $inn): ?array;
}