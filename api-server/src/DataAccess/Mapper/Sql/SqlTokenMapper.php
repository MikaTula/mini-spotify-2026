<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\ITokenMapper;
    use App\Dal\TokenData;

    class SqlTokenMapper implements ITokenMapper
    {
        public function fromRow(array $row): TokenData
        {
            return new TokenData((string) $row['jti'], (int) $row['user_id']);
        }

        public function toRow(TokenData $token): array
        {
            return [
                'jti' => $token->jti,
                'user_id' => $token->userId,
            ];
        }
    }
