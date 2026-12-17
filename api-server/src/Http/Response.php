<?php

    declare(strict_types=1);

    namespace App\Http;

    class Response
    {
        public function __construct(
            public int $status,
            public mixed $body = null,
            public array $headers = [],
            public ?FileBody $file = null,
        ) {}
    }
