<?php

    use App\Api\Controllers\SongController;
    use App\Service\SongFileService;
    use App\Service\SongService;
    use App\Dto\SongDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\AlbumData;
    use App\Dal\Helpers\Role;
    use App\Dal\SingerData;
    use App\Dal\SongData;
    use App\Http\Requests\SongRequest;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class SongApiTest extends TestCase
    {
        private array $songs = [
            ['id' => 1, 'name' => 'In', 'albumId' => 2, 'ownerId' => 7, 'singerIds' => [1]],
            ['id' => 2, 'name' => 'Loose', 'albumId' => null, 'ownerId' => 7, 'singerIds' => [3]],
            ['id' => 3, 'name' => 'Quiet', 'albumId' => 5, 'ownerId' => 7, 'singerIds' => []],
        ];

        public function test_GetAll()
        {
            $mock = $this->createMock(ISongsRepository::class);
            $mock->method('getAll')->willReturn($this->songData());

            $response = (new SongController($this->service($mock)))->getSongs();

            $this->assertEquals(200, $response->status);
            $this->assertEquals($this->songs, $response->body);
            $this->assertNull($response->body[1]['albumId']);
            $this->assertSame([], $response->body[2]['singerIds']);
        }

        public function test_postSong_with_album()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('post')->willReturnCallback(function (SongDto $model) {
                $this->assertEquals(2, $model->albumId);
                $this->assertEquals([1], $model->singerIds);
                $this->assertEquals(7, $model->ownerId);

                return new SongData(4, (string) $model->name, $model->albumId, 7, $model->singerIds);
            });

            $response = (new SongController($this->service($songs, $this->albums(), $this->singers())))->postSong(
                $this->request('POST', ['name' => 'New', 'albumId' => '2', 'singerIds' => '1'], 7),
            );

            $this->assertEquals(201, $response->status);
            $this->assertEquals(2, $response->body['albumId']);
            $this->assertEquals([1], $response->body['singerIds']);
        }

        public function test_postSong_without_album_and_empty_singers()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('post')->willReturnCallback(function (SongDto $model) {
                $this->assertNull($model->albumId);
                $this->assertSame([], $model->singerIds);

                return new SongData(4, 'New', null, 7, []);
            });
            $albums = $this->createMock(IAlbumsRepository::class);
            $albums->expects($this->never())->method('getById');
            $singers = $this->createMock(ISingersRepository::class);
            $singers->expects($this->never())->method('getById');

            $response = (new SongController($this->service($songs, $albums, $singers)))->postSong(
                $this->request('POST', ['name' => 'New', 'singerIds' => ''], 7),
            );

            $this->assertEquals(201, $response->status);
            $this->assertNull($response->body['albumId']);
            $this->assertSame([], $response->body['singerIds']);
        }

        public function test_postSong_unknown_singer_and_album()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->expects($this->never())->method('post');
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->willReturn(null);

            $unknownSinger = (new SongController($this->service($songs, $this->albums(), $singers)))->postSong(
                $this->request('POST', ['name' => 'New', 'singerIds' => '9', 'albumId' => '2'], 7),
            );
            $this->assertEquals(404, $unknownSinger->status);
            $this->assertEquals('No such singer', $unknownSinger->body['message']);

            $unknownAlbum = (new SongController($this->service($songs, $this->createMock(IAlbumsRepository::class), $this->singers())))->postSong(
                $this->request('POST', ['name' => 'New', 'albumId' => '8'], 7),
            );
            $this->assertEquals(404, $unknownAlbum->status);
            $this->assertEquals('No such album', $unknownAlbum->body['message']);
        }

        public function test_put_omitted_singerIds_stays_null_on_the_model()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('getById')->willReturn(new SongData(1, 'In', 2, 7, [1, 3]));
            $songs->method('put')->willReturnCallback(function (SongDto $model) {
                $this->assertNull($model->albumId);
                $this->assertNull($model->singerIds);

                return new SongData(1, 'In', 2, 7, [1, 3]);
            });

            $kept = (new SongController($this->service($songs)))->putSong($this->request('PUT', ['id' => '1'], 7));

            $this->assertEquals(200, $kept->status);
            $this->assertEquals(2, $kept->body['albumId']);
            $this->assertEquals([1, 3], $kept->body['singerIds']);
        }

        public function test_putSong_passes_zero_and_empty_list_to_the_repository()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('getById')->willReturn(new SongData(1, 'In', 2, 7, [1]));
            $songs->expects($this->once())->method('put')->willReturnCallback(function (SongDto $model) {
                $this->assertSame(0, $model->albumId);
                $this->assertSame([], $model->singerIds);

                return new SongData(1, 'In', null, 7, []);
            });

            $response = (new SongController($this->service($songs)))->putSong($this->request('PUT', [
                'id' => '1', 'albumId' => '0', 'singerIds' => [],
            ], 7));

            $this->assertEquals(200, $response->status);
            $this->assertNull($response->body['albumId']);
            $this->assertSame([], $response->body['singerIds']);
        }

        public function test_deleteSong_owner_forbidden_and_admin()
        {
            $songs = $this->createMock(ISongsRepository::class);
            $songs->method('getById')->willReturn(new SongData(1, 'In', 2, 7, [1]));
            $songs->expects($this->once())->method('removeById')->with(1)->willReturn(true);
            $fileRows = $this->createMock(ISongFilesRepository::class);
            $fileRows->expects($this->once())->method('getBySongId')->with(1)->willReturn(null);

            $response = (new SongController($this->service($songs, null, null, $this->files($songs, $fileRows))))->deleteSong($this->request('DELETE', ['id' => '1'], 7));
            $this->assertEquals(204, $response->status);

            $foreign = $this->createMock(ISongsRepository::class);
            $foreign->method('getById')->willReturn(new SongData(1, 'In', 2, 1, [1]));
            $foreign->expects($this->never())->method('removeById');
            $foreignFiles = $this->createMock(ISongFilesRepository::class);
            $foreignFiles->expects($this->never())->method('getBySongId');
            $forbidden = (new SongController($this->service($foreign, null, null, $this->files($foreign, $foreignFiles))))->deleteSong($this->request('DELETE', ['id' => '1'], 7));
            $this->assertEquals(403, $forbidden->status);
            $this->assertEquals('Not the song owner', $forbidden->body['message']);

            $adminSongs = $this->createMock(ISongsRepository::class);
            $adminSongs->method('getById')->willReturn(new SongData(1, 'In', 2, 1, [1]));
            $adminSongs->expects($this->once())->method('removeById')->with(1);
            $adminRows = $this->createMock(ISongFilesRepository::class);
            $adminRows->expects($this->once())->method('getBySongId')->with(1)->willReturn(null);
            $admin = (new SongController($this->service($adminSongs, null, null, $this->files($adminSongs, $adminRows))))->deleteSong(
                $this->request('DELETE', ['id' => '1'], 7, Role::ADMIN->value),
            );
            $this->assertEquals(204, $admin->status);
        }

        public function test_requestRules()
        {
            $this->assertTrue($this->request('POST', ['name' => 'New'])->validate());
            $this->assertTrue($this->request('POST', ['name' => 'New', 'albumId' => '0', 'singerIds' => '1,3'])->validate());
            $this->assertFalse($this->request('POST', ['name' => 'New', 'albumId' => '1.5'])->validate());
            $this->assertFalse($this->request('POST', ['name' => str_repeat('a', 81)])->validate());

            $model = $this->request('POST', ['name' => 'New', 'singerIds' => '1,1,3'])->getModel();
            $this->assertSame([1, 3], $model->singerIds);
            $this->assertNull($model->albumId);
        }

        private function service(
            ISongsRepository $songs,
            ?IAlbumsRepository $albums = null,
            ?ISingersRepository $singers = null,
            ?SongFileService $files = null,
        ): SongService {
            return new SongService(
                $songs,
                $albums ?? $this->albums(),
                $singers ?? $this->singers(),
                $files ?? $this->files($songs, $this->createMock(ISongFilesRepository::class)),
            );
        }

        private function files(ISongsRepository $songs, ISongFilesRepository $rows): SongFileService
        {
            return new SongFileService($songs, $rows, sys_get_temp_dir());
        }

        private function albums(): IAlbumsRepository
        {
            $albums = $this->createMock(IAlbumsRepository::class);
            $albums->method('getById')->willReturnCallback(
                fn(int $id): ?AlbumData => $id === 2 || $id === 5 ? new AlbumData($id, 'A', 2000, 7, []) : null,
            );

            return $albums;
        }

        private function singers(): ISingersRepository
        {
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->willReturnCallback(
                fn(int $id): ?SingerData => in_array($id, [1, 3, 12], true) ? new SingerData($id, 'S') : null,
            );

            return $singers;
        }

        private function request(string $method, array $params, ?int $userId = null, ?string $role = null): SongRequest
        {
            $data = new stdClass();
            $data->params = $params;
            $request = new SongRequest($method, '/api/songs', $data);
            $request->userId = $userId;
            $request->role = $role;

            return $request;
        }

        /** @return SongData[] */
        private function songData(): array
        {
            return array_map(
                static fn(array $row): SongData => new SongData(
                    $row['id'],
                    $row['name'],
                    $row['albumId'],
                    $row['ownerId'],
                    $row['singerIds'],
                ),
                $this->songs,
            );
        }
    }
