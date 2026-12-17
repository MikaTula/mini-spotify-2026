<?php

    declare(strict_types=1);

    namespace App\Http;

    final readonly class ByteRange
    {
        private function __construct(
            public int $start,
            public int $length,
        ) {}

        public function end(): int
        {
            return $this->start + $this->length - 1;
        }

        // shortcut: один Range, набор ranges если понадобится докачка кусками
        public static function parse(string $header, int $size): ?self
        {
            if (!str_starts_with($header, 'bytes=') || $size < 1) {
                return null;
            }

            $spec = substr($header, 6);
            if ($spec === '' || str_contains($spec, ',')) {
                return null;
            }
            if (preg_match('/^(\d+)-(\d*)$/', $spec, $match) !== 1 && preg_match('/^-(\d+)$/', $spec, $match) !== 1) {
                return null;
            }

            if ($spec[0] === '-') {
                $suffix = (int) $match[1];
                if ($suffix < 1) {
                    return null;
                }
                $length = min($suffix, $size);

                return new self($size - $length, $length);
            }

            $start = (int) $match[1];
            if ($start >= $size) {
                return null;
            }
            $end = $match[2] === '' ? $size - 1 : (int) $match[2];
            if ($end < $start) {
                return null;
            }
            if ($end >= $size) {
                $end = $size - 1;
            }

            return new self($start, $end - $start + 1);
        }
    }
