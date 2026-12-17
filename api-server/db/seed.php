<?php

    declare(strict_types=1);

    use App\DataAccess\Provider\RepositoryType;
    use App\DataAccess\Repositories\Redis\RedisAlbumsRepository;
    use App\DataAccess\Repositories\Redis\RedisSongFilesRepository;
    use App\DataAccess\Repositories\Redis\RedisSingersRepository;
    use App\DataAccess\Repositories\Redis\RedisSongsRepository;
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

    $singers = [
        ['id' => 1, 'name' => 'Singer 1'],
        ['id' => 3, 'name' => 'Singer 3'],
        ['id' => 12, 'name' => 'Singer 12'],
    ];

    $albums = [
        ['id' => 2, 'name' => 'We Belong To Nobody', 'year' => 1970, 'ownerId' => 1, 'singerIds' => [1]],
        ['id' => 3, 'name' => 'test album MK1', 'year' => 2222, 'ownerId' => 1, 'singerIds' => []],
        ['id' => 4, 'name' => 'Test Album', 'year' => 1996, 'ownerId' => 1, 'singerIds' => [12]],
        ['id' => 5, 'name' => 'test 222', 'year' => 1, 'ownerId' => 2, 'singerIds' => [3]],
    ];

    $songs = [
        ['id' => 1, 'name' => 'We Belong', 'albumId' => 2, 'ownerId' => 1, 'singerIds' => [1]],
        ['id' => 2, 'name' => 'No Album', 'albumId' => null, 'ownerId' => 1, 'singerIds' => [12]],
        ['id' => 3, 'name' => 'No Singers', 'albumId' => 5, 'ownerId' => 2, 'singerIds' => []],
    ];

    match (RepositoryType::fromEnv()) {
        RepositoryType::File => seedFiles($users, $singers, $albums, $songs),
        RepositoryType::Sql => seedSql($users, $singers, $albums, $songs),
        RepositoryType::Redis => seedRedis($users, $singers, $albums, $songs),
    };

    echo 'seeded ' . getenv('REPOSITORY') . PHP_EOL;

    function seedFiles(array $users, array $singers, array $albums, array $songs): void
    {
        $directory = dirname(__DIR__) . '/resources/input';
        file_put_contents($directory . '/users.txt', json_encode($users));
        file_put_contents($directory . '/singers.txt', json_encode($singers));
        file_put_contents($directory . '/albums.txt', json_encode($albums));
        file_put_contents($directory . '/songs.txt', json_encode($songs));
        file_put_contents($directory . '/song_files.txt', '[]');
        file_put_contents($directory . '/tokens.txt', '[]');
    }

    function seedSql(array $users, array $singers, array $albums, array $songs): void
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

        foreach (['song_files', 'song_singers', 'album_singers', 'singer_links', 'songs', 'albums', 'singers', 'tokens', 'users'] as $table) {
            $pdo->exec('DROP TABLE IF EXISTS ' . $table);
        }

        $schema = file_get_contents(__DIR__ . '/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
            $pdo->exec($statement);
        }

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

        $insertSinger = $pdo->prepare('INSERT INTO singers (id, name) VALUES (:id, :name)');
        foreach ($singers as $row) {
            $insertSinger->execute($row);
        }

        $insertAlbum = $pdo->prepare(
            'INSERT INTO albums (id, name, year, owner_id) VALUES (:id, :name, :year, :ownerId)',
        );
        $insertLink = $pdo->prepare(
            'INSERT INTO singer_links (type, entity_id, singer_id) VALUES (:type, :entityId, :singerId)',
        );
        foreach ($albums as $row) {
            $insertAlbum->execute([
                'id' => $row['id'],
                'name' => $row['name'],
                'year' => $row['year'],
                'ownerId' => $row['ownerId'],
            ]);
            foreach ($row['singerIds'] as $singerId) {
                $insertLink->execute(['type' => 'album', 'entityId' => $row['id'], 'singerId' => $singerId]);
            }
        }

        $insertSong = $pdo->prepare(
            'INSERT INTO songs (id, name, album_id, owner_id) VALUES (:id, :name, :albumId, :ownerId)',
        );
        foreach ($songs as $row) {
            $insertSong->bindValue(':id', $row['id'], PDO::PARAM_INT);
            $insertSong->bindValue(':name', $row['name']);
            $insertSong->bindValue(
                ':albumId',
                $row['albumId'],
                $row['albumId'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT,
            );
            $insertSong->bindValue(':ownerId', $row['ownerId'], PDO::PARAM_INT);
            $insertSong->execute();
            foreach ($row['singerIds'] as $singerId) {
                $insertLink->execute(['type' => 'song', 'entityId' => $row['id'], 'singerId' => $singerId]);
            }
        }
    }

    function seedRedis(array $users, array $singers, array $albums, array $songs): void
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

        $redis->del(
            RedisAlbumsRepository::KEY,
            RedisSongsRepository::KEY,
            RedisSongFilesRepository::KEY,
            RedisSingersRepository::KEY,
            RedisUsersRepository::KEY,
            RedisTokenRepository::KEY,
        );
        $redis->set(RedisUsersRepository::KEY, json_encode($users));
        $redis->set(RedisSingersRepository::KEY, json_encode($singers));
        $redis->set(RedisAlbumsRepository::KEY, json_encode($albums));
        $redis->set(RedisSongsRepository::KEY, json_encode($songs));
        $redis->set(RedisSongFilesRepository::KEY, '[]');
        $redis->set(RedisTokenRepository::KEY, '[]');
    }
