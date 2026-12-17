<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class SongFileData
    {
        public function __construct(
            public int $songId,
            public string $name,
            public int $size,
            public string $createdAt,
            public string $path,
        ) {}

        public function toArray(): array
        {
            return [
                'songId' => $this->songId,
                'name' => $this->name,
                'size' => $this->size,
                'createdAt' => $this->createdAt,
            ];
        }
    }
