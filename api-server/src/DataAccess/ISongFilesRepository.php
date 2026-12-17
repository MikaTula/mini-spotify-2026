<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dal\SongFileData;

    interface ISongFilesRepository
    {
        public function getBySongId(int $songId): ?SongFileData;

        public function save(SongFileData $file): SongFileData;

        public function removeBySongId(int $songId): bool;
    }
