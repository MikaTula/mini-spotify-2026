<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class TokenData
    {
        public function __construct(
            public string $jti,
            public int $userId,
        ) {}
    }
