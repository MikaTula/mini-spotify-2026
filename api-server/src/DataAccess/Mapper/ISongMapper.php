<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\SongData;

    interface ISongMapper
    {
        public function fromRow(array $row): SongData;

        public function toRow(SongData $song): array;
    }
