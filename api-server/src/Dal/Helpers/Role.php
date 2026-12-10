<?php

    declare(strict_types=1);

    namespace App\Dal\Helpers;

    enum Role: string
    {
        case ADMIN = 'admin';
        case USER = 'user';
    }
