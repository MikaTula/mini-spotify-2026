<?php

    use App\DataAccess\ISongsRepository;
    use App\DataAccess\Repositories\File\FileSongFilesRepository;
    use App\Dal\SongData;
    use App\Dal\Helpers\Role;
    use App\Exception\ServiceException;
    use App\Service\SongFileService;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class SongFileTest extends TestCase
    {
        private string $meta;

        private string $storage;

        private string $source;

        protected function setUp(): void
        {
            $this->meta = tempnam(sys_get_temp_dir(), 'songfiles');
            file_put_contents($this->meta, '[]');
            $this->storage = sys_get_temp_dir() . '/song-storage-' . uniqid();
            mkdir($this->storage);
            $this->source = tempnam(sys_get_temp_dir(), 'songbin');
            file_put_contents($this->source, 'abcdef');
        }

        protected function tearDown(): void
        {
            foreach (glob($this->meta . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            if (is_file($this->meta)) {
                unlink($this->meta);
            }
            if (is_file($this->source)) {
                unlink($this->source);
            }
            $bin = $this->storage . '/songs/song-1.bin';
            if (is_file($bin)) {
                unlink($bin);
            }
            if (is_dir($this->storage . '/songs')) {
                rmdir($this->storage . '/songs');
            }
            if (is_dir($this->storage)) {
                rmdir($this->storage);
            }
        }

        public function test_store_replaces_and_hides_path(): void
        {
            $service = $this->service(new SongData(1, 'In', null, 7, []));

            $first = $service->store(1, $this->upload('a.mp3'), 7, Role::USER->value);
            $this->assertSame(['songId' => 1, 'name' => 'a.mp3', 'size' => 6, 'createdAt' => $first->createdAt], $first->toArray());
            $this->assertArrayNotHasKey('path', $first->toArray());
            $this->assertSame('abcdef', file_get_contents($this->storage . '/songs/song-1.bin'));

            file_put_contents($this->source, 'zz');
            $second = $service->store(1, $this->upload('b.mp3'), 7, null);
            $this->assertSame('b.mp3', $second->name);
            $this->assertSame(2, $second->size);
            $this->assertSame('zz', file_get_contents($this->storage . '/songs/song-1.bin'));
        }

        public function test_store_rejects_missing_song_and_foreign_owner(): void
        {
            $missing = $this->service(null);
            try {
                $missing->store(1, $this->upload('a.mp3'), 7, null);
                $this->fail();
            } catch (ServiceException $e) {
                $this->assertSame(404, $e->status->value);
            }

            $foreign = $this->service(new SongData(1, 'In', null, 1, []));
            try {
                $foreign->store(1, $this->upload('a.mp3'), 7, Role::USER->value);
                $this->fail();
            } catch (ServiceException $e) {
                $this->assertSame(403, $e->status->value);
                $this->assertSame('Not the song owner', $e->getMessage());
            }

            $admin = $this->service(new SongData(1, 'In', null, 1, []));
            $stored = $admin->store(1, $this->upload('a.mp3'), 7, Role::ADMIN->value);
            $this->assertSame(1, $stored->songId);
        }

        public function test_send_range_and_missing_file(): void
        {
            $service = $this->service(new SongData(1, 'In', null, 7, []));
            try {
                $service->send(1, null, false);
                $this->fail();
            } catch (ServiceException $e) {
                $this->assertSame(404, $e->status->value);
                $this->assertSame('No such file', $e->getMessage());
            }

            $service->store(1, $this->upload('track.mp3'), 7, null);
            $full = $service->send(1, null, true);
            $this->assertSame(200, $full->status);
            $this->assertSame('bytes', $full->headers['Accept-Ranges']);
            $this->assertStringStartsWith('attachment;', $full->headers['Content-Disposition']);
            $this->assertSame(0, $full->file->offset);
            $this->assertSame(6, $full->file->length);

            $part = $service->send(1, 'bytes=1-3', false);
            $this->assertSame(206, $part->status);
            $this->assertSame('bytes 1-3/6', $part->headers['Content-Range']);
            $this->assertStringStartsWith('inline;', $part->headers['Content-Disposition']);
            ob_start();
            $part->file->send();
            $this->assertSame('bcd', ob_get_clean());

            $bad = $service->send(1, 'bytes=0-1,2-3', true);
            $this->assertSame(416, $bad->status);
            $this->assertNull($bad->file);
            $this->assertSame('bytes */6', $bad->headers['Content-Range']);
        }

        public function test_remove_deletes_bytes_and_row(): void
        {
            $service = $this->service(new SongData(1, 'In', null, 7, []));
            $service->store(1, $this->upload('a.mp3'), 7, null);
            $service->remove(1);

            $this->assertFileDoesNotExist($this->storage . '/songs/song-1.bin');
            try {
                $service->send(1, null, true);
                $this->fail();
            } catch (ServiceException $e) {
                $this->assertSame(404, $e->status->value);
            }
        }

        private function service(?SongData $song): SongFileService
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('getById')->willReturn($song);

            return new SongFileService($songs, new FileSongFilesRepository($this->meta), $this->storage);
        }

        private function upload(string $name): array
        {
            return [
                'name' => $name,
                'tmp_name' => $this->source,
                'error' => UPLOAD_ERR_OK,
            ];
        }
    }
