<?php

    use App\Dto\SongDto;
    use App\DataAccess\Repositories\File\FileSongsRepository;
    use App\Dal\SongData;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class SongsRepositoryTest extends TestCase
    {
        private string $file;

        private array $songs = [
            ['id' => 1, 'name' => 'In', 'albumId' => 2, 'ownerId' => 1, 'singerIds' => [1, 3]],
            ['id' => 2, 'name' => 'Loose', 'albumId' => null, 'ownerId' => 1, 'singerIds' => [12]],
            ['id' => 3, 'name' => 'Quiet', 'albumId' => 5, 'ownerId' => 2, 'singerIds' => []],
        ];

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'songs');
            file_put_contents($this->file, json_encode($this->songs));
        }

        protected function tearDown(): void
        {
            foreach (glob($this->file . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            unlink($this->file);
        }

        public function test_reads_songs_with_and_without_album_and_singers()
        {
            $repo = new FileSongsRepository($this->file);

            $this->assertEquals($this->songs, array_map(
                static fn(SongData $song): array => $song->toArray(),
                $repo->getAll(),
            ));
            $this->assertNull($repo->getById(2)->albumId);
            $this->assertSame([], $repo->getById(3)->singerIds);
            $this->assertNull($repo->getById(10));
        }

        public function test_post_without_album_and_with_duplicate_singers()
        {
            $repo = new FileSongsRepository($this->file);
            $loose = new SongDto();
            $loose->name = 'Free';
            $loose->ownerId = 7;
            $loose->singerIds = [3, 1, 3];

            $created = $repo->post($loose);

            $this->assertNull($created->albumId);
            $this->assertSame([3, 1], $created->singerIds);
            $this->assertEquals($created, (new FileSongsRepository($this->file))->getById(4));
        }

        public function test_put_keeps_omitted_fields_clears_singers_and_detaches_on_zero()
        {
            $repo = new FileSongsRepository($this->file);
            $rename = new SongDto();
            $rename->id = 1;
            $rename->name = 'Renamed';

            $kept = $repo->put($rename);

            $this->assertEquals('Renamed', $kept->name);
            $this->assertEquals(2, $kept->albumId);
            $this->assertSame([1, 3], $kept->singerIds);

            $clear = new SongDto();
            $clear->id = 1;
            $clear->singerIds = [];
            $this->assertSame([], $repo->put($clear)->singerIds);

            $detach = new SongDto();
            $detach->id = 1;
            $detach->albumId = 0;
            $detached = $repo->put($detach);

            $this->assertNull($detached->albumId);
            $this->assertSame([], $detached->singerIds);
            $stored = (new FileSongsRepository($this->file))->getById(1);
            $this->assertNull($stored->albumId);
            $this->assertSame([12], (new FileSongsRepository($this->file))->getById(2)->singerIds);
        }

        public function test_detachAlbum_nulls_album_and_keeps_singerIds()
        {
            $repo = new FileSongsRepository($this->file);

            $repo->detachAlbum(2);

            $song = (new FileSongsRepository($this->file))->getById(1);
            $this->assertNull($song->albumId);
            $this->assertSame([1, 3], $song->singerIds);
            $this->assertEquals(5, (new FileSongsRepository($this->file))->getById(3)->albumId);
        }

        public function test_removeById_drops_only_that_song()
        {
            $repo = new FileSongsRepository($this->file);

            $this->assertTrue($repo->removeById(1));
            $this->assertNull((new FileSongsRepository($this->file))->getById(1));
            $this->assertEquals($this->songs[1], (new FileSongsRepository($this->file))->getById(2)->toArray());
        }
    }
