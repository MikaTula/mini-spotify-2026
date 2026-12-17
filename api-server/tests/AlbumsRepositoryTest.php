<?php

    use App\Dto\AlbumDto;
    use App\DataAccess\Repositories\File\FileAlbumsRepository;
    use App\Dal\AlbumData;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class AlbumsRepositoryTest extends TestCase
    {
        private string $file;

        private array $albums = [
            ['id' => 1, 'name' => 'A', 'year' => 2001, 'ownerId' => 1, 'singerIds' => [1]],
            ['id' => 2, 'name' => 'B', 'year' => 2002, 'ownerId' => 1, 'singerIds' => []],
        ];

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'albums');
            file_put_contents($this->file, json_encode($this->albums));
        }

        protected function tearDown(): void
        {
            foreach (glob($this->file . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            unlink($this->file);
        }

        public function test_reads_albums_from_the_given_file()
        {
            $repo = new FileAlbumsRepository($this->file);

            $this->assertEquals($this->albums, array_map(
                static fn(AlbumData $album): array => $album->toArray(),
                $repo->getAll(),
            ));
            $this->assertArrayNotHasKey('artistId', $repo->getById(1)->toArray());
            $this->assertEquals($this->albums[1], $repo->getById(2)->toArray());
            $this->assertSame([], $repo->getById(2)->singerIds);
            $this->assertNull($repo->getById(10));
        }

        public function test_post_appends_next_id_to_the_same_file()
        {
            $repo = new FileAlbumsRepository($this->file);
            $model = new AlbumDto();
            $model->name = 'New';
            $model->singerIds = [5, 5, 1];
            $model->year = 1999;
            $model->ownerId = 7;

            $created = $repo->post($model);

            $this->assertEquals([
                'id' => 3, 'name' => 'New', 'year' => 1999, 'ownerId' => 7, 'singerIds' => [5, 1],
            ], $created->toArray());
            $this->assertEquals($created, (new FileAlbumsRepository($this->file))->getById(3));
            $this->assertCount(1, glob($this->file . '.*') ?: []);
        }

        public function test_post_missing_singerIds_stores_an_empty_list()
        {
            $repo = new FileAlbumsRepository($this->file);
            $model = new AlbumDto();
            $model->name = 'New';
            $model->year = 1999;
            $model->ownerId = 7;

            $this->assertSame([], $repo->post($model)->singerIds);
        }

        public function test_put_skips_null_fields_and_missing_id()
        {
            $repo = new FileAlbumsRepository($this->file);
            $model = new AlbumDto();
            $model->id = 1;
            $model->name = 'Renamed';
            $model->ownerId = 9;

            $updated = $repo->put($model);

            $this->assertEquals('Renamed', $updated->name);
            $this->assertEquals([1], $updated->singerIds);
            $this->assertEquals(2001, $updated->year);
            $this->assertEquals(1, $updated->ownerId);
            $this->assertEquals($updated, (new FileAlbumsRepository($this->file))->getById(1));

            $missing = new AlbumDto();
            $missing->id = 9;
            $missing->name = 'Nope';
            $this->assertNull($repo->put($missing));
            $this->assertEquals('Renamed', $repo->getById(1)->name);
        }

        public function test_put_empty_singerIds_clears_performers()
        {
            $repo = new FileAlbumsRepository($this->file);
            $model = new AlbumDto();
            $model->id = 1;
            $model->singerIds = [];

            $updated = $repo->put($model);

            $this->assertSame([], $updated->singerIds);
            $this->assertSame([], (new FileAlbumsRepository($this->file))->getById(1)->singerIds);
        }

        public function test_removeById()
        {
            $repo = new FileAlbumsRepository($this->file);

            $this->assertFalse($repo->removeById(9));
            $this->assertTrue($repo->removeById(1));
            $this->assertNull((new FileAlbumsRepository($this->file))->getById(1));
            $this->assertEquals($this->albums[1], (new FileAlbumsRepository($this->file))->getById(2)->toArray());
        }
    }
