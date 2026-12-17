<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\File;

    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\Mapper\File\FileSongFileMapper;
    use App\DataAccess\Mapper\ISongFileMapper;
    use App\Dal\SongFileData;
    use App\Utils\DataUtils;

    class FileSongFilesRepository implements ISongFilesRepository
    {
        /** @var SongFileData[] */
        private array $files;

        public function __construct(
            private readonly string $filePath,
            private readonly ISongFileMapper $mapper = new FileSongFileMapper(),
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
            foreach ($this->files as $key => $file) {
                if ($file->songId === $songId) {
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
            $rows = DataUtils::readDataSource($this->filePath);

            return array_map($this->mapper->fromRow(...), array_values(is_array($rows) ? $rows : []));
        }

        private function write(): void
        {
            DataUtils::writeDataSource($this->filePath, array_map($this->mapper->toRow(...), $this->files));
        }
    }
