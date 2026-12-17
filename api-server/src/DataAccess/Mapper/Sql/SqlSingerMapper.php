<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\ISingerMapper;
    use App\Dal\SingerData;

    class SqlSingerMapper implements ISingerMapper
    {
        public function fromRow(array $row): SingerData
        {
            return new SingerData(
                (int) $row['id'],
                (string) $row['name'],
            );
        }

        public function toRow(SingerData $singer): array
        {
            return [
                'id' => $singer->id,
                'name' => $singer->name,
            ];
        }
    }
