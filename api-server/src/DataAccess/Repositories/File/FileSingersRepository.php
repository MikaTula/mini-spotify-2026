<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\File;

    use App\Dto\SingerDto;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\Mapper\File\FileSingerMapper;
    use App\DataAccess\Mapper\ISingerMapper;
    use App\Dal\SingerData;
    use App\Utils\DataUtils;

    class FileSingersRepository implements ISingersRepository
    {
        /** @var SingerData[] */
        private array $singers;

        public function __construct(
            private readonly string $filePath,
            private readonly ISingerMapper $mapper = new FileSingerMapper(),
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
            foreach ($this->singers as $key => $stored) {
                if ($stored->id === $singer->id) {
                    $updated = new SingerData(
                        $stored->id,
                        $singer->name ?? $stored->name,
                    );
                    $this->singers[$key] = $updated;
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
            $rows = DataUtils::readDataSource($this->filePath);

            return array_map($this->mapper->fromRow(...), array_values(is_array($rows) ? $rows : []));
        }

        private function write(): void
        {
            DataUtils::writeDataSource($this->filePath, array_map($this->mapper->toRow(...), $this->singers));
        }
    }
