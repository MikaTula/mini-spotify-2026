<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class AlbumData
    {
        /** @param int[] $singerIds */
        public function __construct(
            public int $id,
            public string $name,
            public int $year,
            public int $ownerId,
            public array $singerIds,
        ) {}

        public function toArray(): array
        {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'year' => $this->year,
                'ownerId' => $this->ownerId,
                'singerIds' => $this->singerIds,
            ];
        }
    }
