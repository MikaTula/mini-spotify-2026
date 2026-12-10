<?php

    declare(strict_types=1);

    use App\DataAccess\Provider\RepositoryType;
    use App\DataAccess\Repositories\Redis\RedisAlbumsRepository;
    use App\DataAccess\Repositories\Redis\RedisTokenRepository;
    use App\DataAccess\Repositories\Redis\RedisUsersRepository;
    use Dotenv\Dotenv;

    if (PHP_SAPI !== 'cli') {
        fwrite(STDERR, "CLI only\n");
        exit(1);
    }

    require dirname(__DIR__) . '/vendor/autoload.php';

    Dotenv::createUnsafeImmutable(dirname(__DIR__))->safeLoad();

    $users = [
        [
            'id' => 1,
            'email' => 'demo@hello-docker.loc',
            'password' => 'secret',
            'active' => true,
            'activationToken' => null,
            'role' => 'admin',
        ],
        [
            'id' => 2,
            'email' => 'mk@example.com',
            'password' => '12345',
            'active' => true,
            'activationToken' => null,
            'role' => 'user',
        ],
    ];

    foreach ($users as &$user) {
        $user['passwordHash'] = password_hash($user['password'], PASSWORD_DEFAULT);
        unset($user['password']);
    }
    unset($user);

    $albums = [
        ['id' => 2, 'name' => 'We Belong To Nobody', 'artistId' => 1, 'year' => 1970, 'ownerId' => 1],
        ['id' => 3, 'name' => 'test album MK1', 'artistId' => 1, 'year' => 2222, 'ownerId' => 1],
        ['id' => 4, 'name' => 'Test Album', 'artistId' => 12, 'year' => 1996, 'ownerId' => 1],
        ['id' => 5, 'name' => 'test 222', 'artistId' => 3, 'year' => 1, 'ownerId' => 2],
    ];

    match (RepositoryType::fromEnv()) {
        RepositoryType::File => seedFiles($users, $albums),
        RepositoryType::Sql => seedSql($users, $albums),
        RepositoryType::Redis => seedRedis($users, $albums),
    };

    echo 'seeded ' . getenv('REPOSITORY') . PHP_EOL;

    function seedFiles(array $users, array $albums): void
    {
        $directory = dirname(__DIR__) . '/resources/input';
        file_put_contents($directory . '/users.txt', json_encode($users));
        file_put_contents($directory . '/albums.txt', json_encode($albums));
        file_put_contents($directory . '/tokens.txt', '[]');
    }

    function seedSql(array $users, array $albums): void
    {
        $dsn = getenv('DB_DSN');
        $user = getenv('DB_USER');
        $password = getenv('DB_PASSWORD');
        if (!is_string($dsn) || $dsn === '' || !is_string($user) || !is_string($password)) {
            throw new RuntimeException('DB_DSN, DB_USER and DB_PASSWORD are required');
        }

        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $schema = file_get_contents(__DIR__ . '/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
            $pdo->exec($statement);
        }

        $pdo->exec('TRUNCATE TABLE tokens');
        $pdo->exec('TRUNCATE TABLE albums');
        $pdo->exec('TRUNCATE TABLE users');

        $insertUser = $pdo->prepare(
            'INSERT INTO users (id, email, password_hash, active, activation_token, role)
                     VALUES (:id, :email, :passwordHash, :active, :activationToken, :role)',
        );
        foreach ($users as $row) {
            $insertUser->execute([
                'id' => $row['id'],
                'email' => $row['email'],
                'passwordHash' => $row['passwordHash'],
                'active' => $row['active'] ? 1 : 0,
                'activationToken' => $row['activationToken'],
                'role' => $row['role'],
            ]);
        }

        $insertAlbum = $pdo->prepare(
            'INSERT INTO albums (id, name, artist_id, year, owner_id)
                     VALUES (:id, :name, :artistId, :year, :ownerId)',
        );
        foreach ($albums as $row) {
            $insertAlbum->execute($row);
        }

    }

    function seedRedis(array $users, array $albums): void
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

        $redis->del(RedisAlbumsRepository::KEY, RedisUsersRepository::KEY, RedisTokenRepository::KEY);
        $redis->set(RedisUsersRepository::KEY, json_encode($users));
        $redis->set(RedisAlbumsRepository::KEY, json_encode($albums));
        $redis->set(RedisTokenRepository::KEY, '[]');
    }
