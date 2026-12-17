<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Redis;

    use App\Dto\SongDto;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\Mapper\ISongMapper;
    use App\DataAccess\Mapper\Redis\RedisSongMapper;
    use App\Dal\SongData;
    use App\Utils\DataUtils;
    use Redis;

    class RedisSongsRepository implements ISongsRepository
    {
        // shortcut: one JSON document, same shape as the file; per-id keys if queries appear
        public const KEY = 'mini-spotify:songs';

        /** @var SongData[] */
        private array $songs;

        public function __construct(
            private readonly Redis $redis,
            private readonly ISongMapper $mapper = new RedisSongMapper(),
            private readonly string $key = self::KEY,
        ) {
            $this->songs = $this->read();
        }

        public function getAll(): array
        {
            return $this->songs;
        }

        public function getById(int $songId): ?SongData
        {
            foreach ($this->songs as $song) {
                if ($song->id === $songId) {
                    return $song;
                }
            }

            return null;
        }

        public function removeById(int $songId): bool
        {
            foreach ($this->songs as $key => $song) {
                if ($song->id === $songId) {
                    unset($this->songs[$key]);
                    $this->songs = array_values($this->songs);
                    $this->write();

                    return true;
                }
            }

            return false;
        }

        public function put(SongDto $song): ?SongData
        {
            foreach ($this->songs as $index => $stored) {
                if ($stored->id === $song->id) {
                    $updated = new SongData(
                        $stored->id,
                        $song->name ?? $stored->name,
                        $this->albumId($song->albumId, $stored->albumId),
                        $stored->ownerId,
                        DataUtils::uniqueIds($song->singerIds ?? $stored->singerIds),
                    );
                    $this->songs[$index] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function post(SongDto $song): SongData
        {
            $created = new SongData(
                $this->songs === [] ? 1 : $this->songs[array_key_last($this->songs)]->id + 1,
                (string) $song->name,
                $this->albumId($song->albumId, null),
                (int) $song->ownerId,
                DataUtils::uniqueIds($song->singerIds ?? []),
            );
            $this->songs[] = $created;
            $this->write();

            return $created;
        }

        public function detachAlbum(int $albumId): void
        {
            $changed = false;
            foreach ($this->songs as $key => $song) {
                if ($song->albumId === $albumId) {
                    $this->songs[$key] = new SongData(
                        $song->id,
                        $song->name,
                        null,
                        $song->ownerId,
                        $song->singerIds,
                    );
                    $changed = true;
                }
            }
            if ($changed) {
                $this->write();
            }
        }

        /** @return SongData[] */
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
            $this->redis->set($this->key, json_encode(array_map($this->mapper->toRow(...), $this->songs)));
        }

        private function albumId(?int $requested, ?int $stored): ?int
        {
            if ($requested === null) {
                return $stored;
            }

            return $requested === 0 ? null : $requested;
        }
    }
