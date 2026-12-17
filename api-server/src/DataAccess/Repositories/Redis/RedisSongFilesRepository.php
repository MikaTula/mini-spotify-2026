<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Redis;

    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\Mapper\ISongFileMapper;
    use App\DataAccess\Mapper\Redis\RedisSongFileMapper;
    use App\Dal\SongFileData;
    use Redis;

    class RedisSongFilesRepository implements ISongFilesRepository
    {
        // shortcut: one JSON document, same shape as the file; per-id keys if queries appear
        public const KEY = 'mini-spotify:song-files';

        /** @var SongFileData[] */
        private array $files;

        public function __construct(
            private readonly Redis $redis,
            private readonly ISongFileMapper $mapper = new RedisSongFileMapper(),
            private readonly string $key = self::KEY,
        ) {
            $this->files = $this->read();
        }

        public function getBySongId(int $songId): ?SongFileData
        {
            foreach ($this->files as $file) {
                if ($file->songId === $songId) {
                    return $file;
                }
            }

            return null;
        }

        public function save(SongFileData $file): SongFileData
        {
            foreach ($this->files as $key => $stored) {
                if ($stored->songId === $file->songId) {
                    $this->files[$key] = $file;
                    $this->write();

                    return $file;
                }
            }

            $this->files[] = $file;
            $this->write();

            return $file;
        }

        public function removeBySongId(int $songId): bool
        {
            foreach ($this->files as $key => $stored) {
                if ($stored->songId === $songId) {
                    unset($this->files[$key]);
                    $this->files = array_values($this->files);
                    $this->write();

                    return true;
                }
            }

            return false;
        }

        /** @return SongFileData[] */
        private function read(): array
        {
            $raw = $this->redis->get($this->key);
            if (!is_string($raw) || $raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);

            return array_map($this->mapper->fromRow(...), array_values(is_array($decoded) ? $decoded : []));
        }

        private function write(): void
        {
            $this->redis->set($this->key, json_encode(array_map($this->mapper->toRow(...), $this->files)));
        }
    }
