<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class UserData
    {
        public function __construct(
            public int $id,
            public string $email,
            public string $passwordHash,
            public bool $active,
            public ?string $activationToken,
            public string $role,
        ) {}

        public function toArray(): array
        {
            // хеш и токен активации в ответ API не входят
            return [
                'id' => $this->id,
                'email' => $this->email,
                'active' => $this->active,
                'role' => $this->role,
            ];
        }
    }
