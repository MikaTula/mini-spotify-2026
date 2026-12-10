<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\Repositories\File\FileAlbumsRepository;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\Mapper\File\FileAlbumMapper;
    use App\DataAccess\Mapper\File\FileTokenMapper;
    use App\DataAccess\Mapper\File\FileUserMapper;
    use App\DataAccess\ITokenRepository;
    use App\DataAccess\IUsersRepository;

    readonly class FileRepositoryProvider implements IRepositoryProvider
    {
        public function __construct(private string $directory) {}

        public static function default(): self
        {
            return new self(dirname(__DIR__, 3) . '/resources/input');
        }

        public function albums(): IAlbumsRepository
        {
            return new FileAlbumsRepository($this->directory . '/albums.txt', new FileAlbumMapper());
        }

        public function users(): IUsersRepository
        {
            return new FileUsersRepository($this->directory . '/users.txt', new FileUserMapper());
        }

        public function tokens(): ITokenRepository
        {
            return new FileTokenRepository($this->directory . '/tokens.txt', new FileTokenMapper());
        }
    }
