<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\ITokenRepository;
    use App\DataAccess\IUsersRepository;
    use App\DataAccess\Mapper\Sql\SqlAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlSingerMapper;
    use App\DataAccess\Mapper\Sql\SqlSongFileMapper;
    use App\DataAccess\Mapper\Sql\SqlSongMapper;
    use App\DataAccess\Mapper\Sql\SqlTokenMapper;
    use App\DataAccess\Mapper\Sql\SqlUserMapper;
    use App\DataAccess\Repositories\Sql\SqlAlbumsRepository;
    use App\DataAccess\Repositories\Sql\SqlSingersRepository;
    use App\DataAccess\Repositories\Sql\SqlSongFilesRepository;
    use App\DataAccess\Repositories\Sql\SqlSongsRepository;
    use App\DataAccess\Repositories\Sql\SqlTokenRepository;
    use App\DataAccess\Repositories\Sql\SqlUsersRepository;
    use PDO;
    use RuntimeException;

    class SqlRepositoryProvider implements IRepositoryProvider
    {
        public function __construct(private readonly PDO $pdo) {}

        public static function fromEnv(): self
        {
            $dsn = getenv('DB_DSN');
            $user = getenv('DB_USER');
            $password = getenv('DB_PASSWORD');
            if (!is_string($dsn) || $dsn === '' || !is_string($user) || !is_string($password)) {
                throw new RuntimeException('DB_DSN, DB_USER and DB_PASSWORD are required');
            }

            return new self(new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]));
        }

        public function albums(): IAlbumsRepository
        {
            return new SqlAlbumsRepository($this->pdo, new SqlAlbumMapper());
        }

        public function songs(): ISongsRepository
        {
            return new SqlSongsRepository($this->pdo, new SqlSongMapper());
        }

        public function songFiles(): ISongFilesRepository
        {
            return new SqlSongFilesRepository($this->pdo, new SqlSongFileMapper());
        }

        public function singers(): ISingersRepository
        {
            return new SqlSingersRepository($this->pdo, new SqlSingerMapper());
        }

        public function users(): IUsersRepository
        {
            return new SqlUsersRepository($this->pdo, new SqlUserMapper());
        }

        public function tokens(): ITokenRepository
        {
            return new SqlTokenRepository($this->pdo, new SqlTokenMapper());
        }
    }
