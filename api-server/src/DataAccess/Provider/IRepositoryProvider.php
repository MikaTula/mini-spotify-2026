<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\ITokenRepository;
    use App\DataAccess\IUsersRepository;

    interface IRepositoryProvider
    {
        public function albums(): IAlbumsRepository;

        public function songs(): ISongsRepository;

        public function songFiles(): ISongFilesRepository;

        public function singers(): ISingersRepository;

        public function users(): IUsersRepository;

        public function tokens(): ITokenRepository;
    }
