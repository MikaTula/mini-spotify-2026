<?php

    declare(strict_types=1);

    namespace App\Dal;

    readonly class SongData
    {
        /** @param int[] $singerIds */
        public function __construct(
            public int $id,
            public string $name,
            public ?int $albumId,
            public int $ownerId,
            public array $singerIds,
        ) {}

        public function toArray(): array
        {
            return [
                'id' => $this->id,
                'name' => $this->name,
                'albumId' => $this->albumId,
                'ownerId' => $this->ownerId,
                'singerIds' => $this->singerIds,
            ];
        }
    }
