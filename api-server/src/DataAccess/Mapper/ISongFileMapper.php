<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\SongFileData;

    interface ISongFileMapper
    {
        public function fromRow(array $row): SongFileData;

        public function toRow(SongFileData $file): array;
    }
