<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dto\SongDto;
    use App\Dal\SongData;

    interface ISongsRepository
    {
        /** @return SongData[] */
        public function getAll(): array;

        public function getById(int $songId): ?SongData;

        public function removeById(int $songId): bool;

        public function put(SongDto $song): ?SongData;

        public function post(SongDto $song): SongData;

        public function detachAlbum(int $albumId): void;
    }
