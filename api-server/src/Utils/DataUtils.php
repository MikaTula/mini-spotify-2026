<?php

    declare(strict_types=1);

    namespace App\Utils;

    class DataUtils
    {
        public static function readDataSource(string $fileName): array
        {
            $ourData = file_get_contents($fileName);
            return json_decode($ourData, true);
        }

        /**
         * @param array<int, mixed> $ids
         * @return int[]
         */
        public static function uniqueIds(array $ids): array
        {
            $unique = [];
            foreach ($ids as $id) {
                $id = (int) $id;
                if (!in_array($id, $unique, true)) {
                    $unique[] = $id;
                }
            }

            return $unique;
        }

        public static function writeDataSource(string $fileName, mixed $data): void
        {
            // make backup
            self::makeBackUp($fileName);

            $tmp = $fileName . '.tmp';
            file_put_contents($tmp, json_encode($data));
            // shortcut: Windows cannot replace an existing file via rename, unlink then rename
            if (is_file($fileName) && !rename($tmp, $fileName)) {
                unlink($fileName);
                rename($tmp, $fileName);
            } elseif (!is_file($fileName)) {
                rename($tmp, $fileName);
            }
        }

        private static function makeBackUp(string $fileName): void
        {
            file_put_contents($fileName . '.' . date("Ymd-His"), file_get_contents($fileName));
        }
    }
