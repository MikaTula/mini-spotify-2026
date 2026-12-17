<?php

    declare(strict_types=1);

    namespace App\Http;

    final readonly class FileBody
    {
        public function __construct(
            public string $path,
            public int $offset,
            public int $length,
        ) {}

        public function send(): void
        {
            $handle = fopen($this->path, 'rb');
            if ($handle === false) {
                return;
            }

            fseek($handle, $this->offset);
            $left = $this->length;
            while ($left > 0 && !feof($handle)) {
                $chunk = fread($handle, min(8192, $left));
                if (!is_string($chunk) || $chunk === '') {
                    break;
                }
                echo $chunk;
                $left -= strlen($chunk);
                flush();
            }
            fclose($handle);
        }
    }
