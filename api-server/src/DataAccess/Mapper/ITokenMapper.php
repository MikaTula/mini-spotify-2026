<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\TokenData;

    interface ITokenMapper
    {
        public function fromRow(array $row): TokenData;

        public function toRow(TokenData $token): array;
    }
