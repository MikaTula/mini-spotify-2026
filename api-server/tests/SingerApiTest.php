<?php

    use App\Api\Controllers\SingerController;
    use App\Service\SingerService;
    use App\Dto\SingerDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\AlbumData;
    use App\Dal\SingerData;
    use App\Dal\SongData;
    use App\Http\Requests\SingerRequest;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class SingerApiTest extends TestCase
    {
        public function test_GetAll()
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getAll')->willReturn([new SingerData(1, 'Singer 1')]);

            $response = (new SingerController($this->service($singers)))->getSingers();

            $this->assertEquals(200, $response->status);
            $this->assertEquals([['id' => 1, 'name' => 'Singer 1']], $response->body);
        }

        public function test_post_and_put()
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('post')->willReturnCallback(
                fn(SingerDto $model): SingerData => new SingerData(4, (string) $model->name),
            );
            $created = (new SingerController($this->service($singers)))->postSinger($this->request('POST', ['name' => 'New']));
            $this->assertEquals(201, $created->status);
            $this->assertEquals(['id' => 4, 'name' => 'New'], $created->body);

            $singers->method('getById')->willReturn(new SingerData(1, 'Old'));
            $singers->method('put')->willReturn(new SingerData(1, 'New'));
            $updated = (new SingerController($this->service($singers)))->putSinger($this->request('PUT', ['id' => '1', 'name' => 'New']));
            $this->assertEquals(200, $updated->status);
            $this->assertEquals('New', $updated->body['name']);
        }

        public function test_delete_free_singer()
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->willReturn(new SingerData(9, 'Free'));
            $singers->expects($this->once())->method('removeById')->with(9)->willReturn(true);

            $response = (new SingerController($this->service($singers)))->deleteSinger($this->request('DELETE', ['id' => '9']));

            $this->assertEquals(204, $response->status);
            $this->assertNull($response->body);
        }

        public function test_delete_linked_singer_is_conflict()
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->willReturn(new SingerData(1, 'Used'));
            $singers->expects($this->never())->method('removeById');
            $albums = $this->createMock(IAlbumsRepository::class);
            $albums->method('getAll')->willReturn([new AlbumData(2, 'A', 1970, 1, [1])]);

            $byAlbum = (new SingerController($this->service($singers, $albums)))->deleteSinger($this->request('DELETE', ['id' => '1']));
            $this->assertEquals(409, $byAlbum->status);
            $this->assertEquals('Singer is in use', $byAlbum->body['message']);

            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('getAll')->willReturn([new SongData(1, 'Track', null, 1, [3])]);
            $bySong = (new SingerController($this->service($singers, $this->createMock(IAlbumsRepository::class), $songs)))->deleteSinger(
                $this->request('DELETE', ['id' => '3']),
            );
            $this->assertEquals(409, $bySong->status);
            $this->assertEquals('Singer is in use', $bySong->body['message']);
        }

        public function test_delete_missing()
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->willReturn(null);
            $singers->expects($this->never())->method('removeById');

            $response = (new SingerController($this->service($singers)))->deleteSinger($this->request('DELETE', ['id' => '4']));

            $this->assertEquals(404, $response->status);
            $this->assertEquals('No such singer', $response->body['message']);
        }

        public function test_requestRules()
        {
            $this->assertTrue($this->request('POST', ['name' => 'New'])->validate());
            $this->assertFalse($this->request('POST', ['name' => str_repeat('a', 81)])->validate());
            $this->assertFalse($this->request('DELETE', [])->validate());
        }

        private function service(
            ISingersRepository $singers,
            ?IAlbumsRepository $albums = null,
            ?ISongsRepository $songs = null,
        ): SingerService {
            return new SingerService(
                $singers,
                $albums ?? $this->createMock(IAlbumsRepository::class),
                $songs ?? $this->createMock(ISongsRepository::class),
            );
        }

        private function request(string $method, array $params): SingerRequest
        {
            $data = new stdClass();
            $data->params = $params;

            return new SingerRequest($method, '/api/singers', $data);
        }
    }
