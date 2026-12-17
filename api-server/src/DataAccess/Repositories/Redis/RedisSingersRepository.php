<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Redis;

    use App\Dto\SingerDto;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\Mapper\ISingerMapper;
    use App\DataAccess\Mapper\Redis\RedisSingerMapper;
    use App\Dal\SingerData;
    use Redis;

    class RedisSingersRepository implements ISingersRepository
    {
        // shortcut: one JSON document, same shape as the file; per-id keys if queries appear
        public const KEY = 'mini-spotify:singers';

        /** @var SingerData[] */
        private array $singers;

        public function __construct(
            private readonly Redis $redis,
            private readonly ISingerMapper $mapper = new RedisSingerMapper(),
            private readonly string $key = self::KEY,
        ) {
            $this->singers = $this->read();
        }

        public function getAll(): array
        {
            return $this->singers;
        }

        public function getById(int $singerId): ?SingerData
        {
            foreach ($this->singers as $singer) {
                if ($singer->id === $singerId) {
                    return $singer;
                }
            }

            return null;
        }

        public function removeById(int $singerId): bool
        {
            foreach ($this->singers as $key => $singer) {
                if ($singer->id === $singerId) {
                    unset($this->singers[$key]);
                    $this->singers = array_values($this->singers);
                    $this->write();

                    return true;
                }
            }

            return false;
        }

        public function put(SingerDto $singer): ?SingerData
        {
            foreach ($this->singers as $index => $stored) {
                if ($stored->id === $singer->id) {
                    $updated = new SingerData(
                        $stored->id,
                        $singer->name ?? $stored->name,
                    );
                    $this->singers[$index] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function post(SingerDto $singer): SingerData
        {
            $created = new SingerData(
                $this->singers === [] ? 1 : $this->singers[array_key_last($this->singers)]->id + 1,
                (string) $singer->name,
            );
            $this->singers[] = $created;
            $this->write();

            return $created;
        }

        /** @return SingerData[] */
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
            $this->redis->set($this->key, json_encode(array_map($this->mapper->toRow(...), $this->singers)));
        }
    }
