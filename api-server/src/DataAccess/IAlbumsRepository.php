<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dto\AlbumDto;
    use App\Dal\AlbumData;

    interface IAlbumsRepository
    {
        /** @return AlbumData[] */
        public function getAll(): array;

        public function getById(int $albumId): ?AlbumData;

        public function removeById(int $albumId): bool;

        public function put(AlbumDto $album): ?AlbumData;

        public function post(AlbumDto $album): AlbumData;
    }
