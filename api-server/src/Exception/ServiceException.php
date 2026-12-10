<?php

    declare(strict_types=1);

    namespace App\Exception;

    use App\Http\ResponseCode;
    use RuntimeException;

    final class ServiceException extends RuntimeException
    {
        public function __construct(
            public readonly ResponseCode $status,
            string $message,
        ) {
            parent::__construct($message);
        }
    }
