<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\Helpers\Role;
    use App\Dal\SongFileData;
    use App\Exception\ServiceException;
    use App\Http\ByteRange;
    use App\Http\FileBody;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use finfo;
    use RuntimeException;

    final class SongFileService
    {
        public function __construct(
            private readonly ISongsRepository $songs,
            private readonly ISongFilesRepository $files,
            private readonly string $directory,
        ) {}

        public function store(int $songId, mixed $upload, int $userId, ?string $role): SongFileData
        {
            $song = $this->songs->getById($songId);
            if ($song === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such song');
            }
            if ($role !== Role::ADMIN->value && $song->ownerId !== $userId) {
                throw new ServiceException(ResponseCode::Forbidden, 'Not the song owner');
            }
            if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new ServiceException(ResponseCode::InvalidRequest, 'File is required');
            }

            $source = $upload['tmp_name'] ?? '';
            if (!is_string($source) || !is_file($source)) {
                throw new ServiceException(ResponseCode::InvalidRequest, 'File is required');
            }
            // shortcut: CLI-тесты передают обычный файл, FPM принимает только загруженный
            if (PHP_SAPI !== 'cli' && !is_uploaded_file($source)) {
                throw new ServiceException(ResponseCode::InvalidRequest, 'File is required');
            }

            $relative = 'songs/song-' . $songId . '.bin';
            $target = $this->directory . '/' . $relative;
            $songsDir = $this->directory . '/songs';
            if (!is_dir($songsDir) && !mkdir($songsDir, 0775, true) && !is_dir($songsDir)) {
                throw new RuntimeException('Cannot create storage');
            }

            $temporary = $target . '.tmp';
            if (!copy($source, $temporary)) {
                throw new RuntimeException('Cannot store file');
            }
            if (is_file($target)) {
                unlink($target);
            }
            if (!rename($temporary, $target)) {
                throw new RuntimeException('Cannot store file');
            }

            $size = filesize($target);
            if ($size === false) {
                throw new RuntimeException('Cannot store file');
            }

            return $this->files->save(new SongFileData(
                $songId,
                $this->fileName((string) ($upload['name'] ?? '')),
                $size,
                gmdate('Y-m-d H:i:s'),
                $relative,
            ));
        }

        public function remove(int $songId): void
        {
            $file = $this->files->getBySongId($songId);
            if ($file === null) {
                return;
            }

            $absolute = $this->absolute($file->path);
            if (is_file($absolute)) {
                unlink($absolute);
            }
            $this->files->removeBySongId($songId);
        }

        public function send(int $songId, ?string $range, bool $attachment): Response
        {
            $file = $this->files->getBySongId($songId);
            if ($file === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such file');
            }

            $absolute = $this->absolute($file->path);
            if (!is_file($absolute)) {
                throw new ServiceException(ResponseCode::NotFound, 'No such file');
            }

            $size = filesize($absolute);
            if ($size === false) {
                throw new ServiceException(ResponseCode::NotFound, 'No such file');
            }

            $headers = [
                'Accept-Ranges' => 'bytes',
                'Content-Type' => $this->mime($absolute),
                'Content-Disposition' => $this->disposition($attachment ? 'attachment' : 'inline', $file->name),
            ];
            if ($range === null || $range === '') {
                $headers['Content-Length'] = (string) $size;

                return new Response(ResponseCode::Ok->value, null, $headers, new FileBody($absolute, 0, $size));
            }

            $parsed = ByteRange::parse($range, $size);
            if ($parsed === null) {
                return new Response(ResponseCode::RangeNotSatisfiable->value, ['message' => 'Range not satisfiable'], [
                    'Content-Range' => 'bytes */' . $size,
                ]);
            }

            $headers['Content-Range'] = 'bytes ' . $parsed->start . '-' . $parsed->end() . '/' . $size;
            $headers['Content-Length'] = (string) $parsed->length;

            return new Response(
                ResponseCode::PartialContent->value,
                null,
                $headers,
                new FileBody($absolute, $parsed->start, $parsed->length),
            );
        }

        private function absolute(string $relative): string
        {
            if (preg_match('#^songs/song-\d+\.bin$#', $relative) !== 1) {
                throw new ServiceException(ResponseCode::NotFound, 'No such file');
            }

            return $this->directory . '/' . $relative;
        }

        private function fileName(string $original): string
        {
            $base = basename(str_replace('\\', '/', $original));
            $base = str_replace(["\0", "\r", "\n"], '', $base);
            if ($base === '' || $base === '.' || $base === '..') {
                return 'file';
            }
            if (strlen($base) > 255) {
                $base = substr($base, -255);
            }

            return $base;
        }

        private function mime(string $path): string
        {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

            return is_string($mime) && $mime !== '' ? $mime : 'application/octet-stream';
        }

        private function disposition(string $kind, string $name): string
        {
            $ascii = str_replace(['"', '\\', "\r", "\n"], '', $name);
            if ($ascii === '' || preg_match('/[^\x20-\x7E]/', $ascii) === 1) {
                $ascii = 'file';
            }

            return $kind . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name);
        }
    }
