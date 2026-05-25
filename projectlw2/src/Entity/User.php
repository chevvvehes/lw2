<?php

namespace App\Entity;

final class User
{
    public const STATUS_ACTIVE = 'Активен';
    public const STATUS_INACTIVE = 'Не активен';

    public function __construct(
        private readonly string $lastName,
        private readonly string $firstName,
        private readonly int $age,
        private readonly string $email,
        private readonly string $status,
    ) {
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getAge(): int
    {
        return $this->age;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public static function normalizeStatus(string $status): ?string
    {
        $normalized = mb_strtolower(trim($status));

        return match ($normalized) {
            '1', 'active', 'активен' => self::STATUS_ACTIVE,
            '0', 'inactive', 'не активен', 'неактивен' => self::STATUS_INACTIVE,
            default => null,
        };
    }
}
