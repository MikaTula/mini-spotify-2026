<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\File;

    use App\DataAccess\Mapper\ITokenMapper;
    use App\Dal\TokenData;

    class FileTokenMapper implements ITokenMapper
    {
        public function fromRow(array $row): TokenData
        {
            return new TokenData((string) $row['jti'], (int) $row['userId']);
        }

        public function toRow(TokenData $token): array
        {
            return [
                'jti' => $token->jti,
                'userId' => $token->userId,
            ];
        }
    }
