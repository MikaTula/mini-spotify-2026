<?php

    use App\DataAccess\Repositories\File\FileAlbumsRepository;
    use App\DataAccess\Repositories\File\FileSingersRepository;
    use App\DataAccess\Repositories\File\FileSongFilesRepository;
    use App\DataAccess\Repositories\File\FileSongsRepository;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\DataAccess\Provider\RepositoryType;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class RepositoryProviderTest extends TestCase
    {
        private string|false $previous;

        protected function setUp(): void
        {
            $this->previous = getenv('REPOSITORY');
        }

        protected function tearDown(): void
        {
            if ($this->previous === false) {
                putenv('REPOSITORY');
            } else {
                putenv('REPOSITORY=' . $this->previous);
            }
        }

        public function test_from_env_accepts_known_types(): void
        {
            putenv('REPOSITORY=file');
            $this->assertSame(RepositoryType::File, RepositoryType::fromEnv());
            putenv('REPOSITORY=sql');
            $this->assertSame(RepositoryType::Sql, RepositoryType::fromEnv());
            putenv('REPOSITORY=redis');
            $this->assertSame(RepositoryType::Redis, RepositoryType::fromEnv());
        }

        public function test_from_env_rejects_unknown(): void
        {
            putenv('REPOSITORY=mongo');
            $this->expectException(RuntimeException::class);
            RepositoryType::fromEnv();
        }

        public function test_file_provider_returns_file_repositories(): void
        {
            putenv('REPOSITORY=file');
            $provider = RepositoryType::fromEnv()->provider();

            $this->assertInstanceOf(FileAlbumsRepository::class, $provider->albums());
            $this->assertInstanceOf(FileSongsRepository::class, $provider->songs());
            $this->assertInstanceOf(FileSongFilesRepository::class, $provider->songFiles());
            $this->assertInstanceOf(FileSingersRepository::class, $provider->singers());
            $this->assertInstanceOf(FileUsersRepository::class, $provider->users());
            $this->assertInstanceOf(FileTokenRepository::class, $provider->tokens());
        }
    }
