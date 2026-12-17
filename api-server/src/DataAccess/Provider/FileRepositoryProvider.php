<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\Repositories\File\FileAlbumsRepository;
    use App\DataAccess\Repositories\File\FileSingersRepository;
    use App\DataAccess\Repositories\File\FileSongFilesRepository;
    use App\DataAccess\Repositories\File\FileSongsRepository;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\Mapper\File\FileAlbumMapper;
    use App\DataAccess\Mapper\File\FileSingerMapper;
    use App\DataAccess\Mapper\File\FileSongFileMapper;
    use App\DataAccess\Mapper\File\FileSongMapper;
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

        public function songs(): ISongsRepository
        {
            return new FileSongsRepository($this->directory . '/songs.txt', new FileSongMapper());
        }

        public function songFiles(): ISongFilesRepository
        {
            return new FileSongFilesRepository($this->directory . '/song_files.txt', new FileSongFileMapper());
        }

        public function singers(): ISingersRepository
        {
            return new FileSingersRepository($this->directory . '/singers.txt', new FileSingerMapper());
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
