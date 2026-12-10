<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class AlbumData
    {
        public function __construct(
            public int $id,
            public string $name,
            public int $artistId,
            public int $year,
            public int $ownerId,
        ) {}

        public function toArray(): array
        {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'artistId' => $this->artistId,
                'year' => $this->year,
                'ownerId' => $this->ownerId,
            ];
        }
    }
