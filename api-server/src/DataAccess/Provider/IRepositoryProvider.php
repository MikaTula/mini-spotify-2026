<?php

    declare(strict_types=1);

    namespace App\DataAccess\Provider;

    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ITokenRepository;
    use App\DataAccess\IUsersRepository;

    interface IRepositoryProvider
    {
        public function albums(): IAlbumsRepository;

        public function users(): IUsersRepository;

        public function tokens(): ITokenRepository;
    }
