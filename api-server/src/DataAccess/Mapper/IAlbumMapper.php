<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\AlbumData;

    interface IAlbumMapper
    {
        public function fromRow(array $row): AlbumData;

        public function toRow(AlbumData $album): array;
    }
