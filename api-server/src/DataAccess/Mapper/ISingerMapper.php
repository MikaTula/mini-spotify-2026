<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\SingerData;

    interface ISingerMapper
    {
        public function fromRow(array $row): SingerData;

        public function toRow(SingerData $singer): array;
    }
