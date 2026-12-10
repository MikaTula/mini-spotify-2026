<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use RuntimeException;

    enum RepositoryType: string
    {
        case File = 'file';
        case Sql = 'sql';
        case Redis = 'redis';

        public static function fromEnv(): self
        {
            $value = getenv('REPOSITORY');
            $type = is_string($value) ? self::tryFrom($value) : null;
            if ($type === null) {
                throw new RuntimeException('REPOSITORY must be file, sql or redis');
            }

            return $type;
        }

        public function provider(): IRepositoryProvider
        {
            return match ($this) {
                self::File => FileRepositoryProvider::default(),
                self::Sql => SqlRepositoryProvider::fromEnv(),
                self::Redis => RedisRepositoryProvider::fromEnv(),
            };
        }
    }
