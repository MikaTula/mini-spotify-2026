<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Api\Models\AlbumModel;

    interface IAlbumsRepository
    {
        public function getAll(): ?array;

        public function getById(int $albumId): ?array;

        public function removeById(int $albumId): bool;

        public function put(AlbumModel $albumModel): ?array;

        public function post(AlbumModel $album, int $ownerId): array;
    }
