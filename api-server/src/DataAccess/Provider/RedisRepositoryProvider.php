<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\ITokenRepository;
    use App\DataAccess\IUsersRepository;
    use App\DataAccess\Mapper\Redis\RedisAlbumMapper;
    use App\DataAccess\Mapper\Redis\RedisSingerMapper;
    use App\DataAccess\Mapper\Redis\RedisSongFileMapper;
    use App\DataAccess\Mapper\Redis\RedisSongMapper;
    use App\DataAccess\Mapper\Redis\RedisTokenMapper;
    use App\DataAccess\Mapper\Redis\RedisUserMapper;
    use App\DataAccess\Repositories\Redis\RedisAlbumsRepository;
    use App\DataAccess\Repositories\Redis\RedisSingersRepository;
    use App\DataAccess\Repositories\Redis\RedisSongFilesRepository;
    use App\DataAccess\Repositories\Redis\RedisSongsRepository;
    use App\DataAccess\Repositories\Redis\RedisTokenRepository;
    use App\DataAccess\Repositories\Redis\RedisUsersRepository;
    use Redis;
    use RuntimeException;

    class RedisRepositoryProvider implements IRepositoryProvider
    {
        public function __construct(private readonly Redis $redis) {}

        public static function fromEnv(): self
        {
            $host = getenv('REDIS_HOST');
            $port = getenv('REDIS_PORT');
            if (!is_string($host) || $host === '' || !is_string($port) || $port === '') {
                throw new RuntimeException('REDIS_HOST and REDIS_PORT are required');
            }

            $redis = new Redis();
            if (!$redis->connect($host, (int) $port, 2.0)) {
                throw new RuntimeException('Cannot connect to Redis');
            }

            return new self($redis);
        }

        public function albums(): IAlbumsRepository
        {
            return new RedisAlbumsRepository($this->redis, new RedisAlbumMapper());
        }

        public function songs(): ISongsRepository
        {
            return new RedisSongsRepository($this->redis, new RedisSongMapper());
        }

        public function songFiles(): ISongFilesRepository
        {
            return new RedisSongFilesRepository($this->redis, new RedisSongFileMapper());
        }

        public function singers(): ISingersRepository
        {
            return new RedisSingersRepository($this->redis, new RedisSingerMapper());
        }

        public function users(): IUsersRepository
        {
            return new RedisUsersRepository($this->redis, new RedisUserMapper());
        }

        public function tokens(): ITokenRepository
        {
            return new RedisTokenRepository($this->redis, new RedisTokenMapper());
        }
    }
