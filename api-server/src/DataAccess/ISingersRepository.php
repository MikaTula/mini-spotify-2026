<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dto\SingerDto;
    use App\Dal\SingerData;

    interface ISingersRepository
    {
        /** @return SingerData[] */
        public function getAll(): array;

        public function getById(int $singerId): ?SingerData;

        public function removeById(int $singerId): bool;

        public function put(SingerDto $singer): ?SingerData;

        public function post(SingerDto $singer): SingerData;
    }
