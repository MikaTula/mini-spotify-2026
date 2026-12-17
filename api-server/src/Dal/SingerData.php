<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class SingerData
    {
        public function __construct(
            public int $id,
            public string $name,
        ) {}

        public function toArray(): array
        {
            return [
                'id' => $this->id,
                'name' => $this->name,
            ];
        }
    }
