<?php

    declare(strict_types=1);

    namespace App\Http;

    enum ResponseCode: int
    {
        case Ok = 200;

        case Created = 201;

        case NoContent = 204;

        case InvalidRequest = 400;

        case Unauthorized = 401;

        case Forbidden = 403;

        case NotFound = 404;

        case Conflict = 409;
    }
