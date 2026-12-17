<?php

    use App\Api\Controllers\AlbumController;
    use App\Service\AlbumService;
    use App\Dto\AlbumDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\AlbumData;
    use App\Dal\Helpers\Role;
    use App\Dal\SingerData;
    use App\Http\Middleware\AuthMiddleware;
    use App\Http\Middleware\MiddlewarePipeline;
    use App\Http\Middleware\ValidatorMiddleware;
    use App\Http\Requests\AlbumRequest;
    use App\Http\Response;
    use App\Http\Routing\Route;
    use App\Http\Routing\Router;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class AlbumApiTest extends TestCase
    {
        private array $albums = [
            ['id' => 1, 'name' => 'Test Name 1', 'year' => 2002, 'ownerId' => 0, 'singerIds' => [1]],
            ['id' => 2, 'name' => 'Test Name 2', 'year' => 2024, 'ownerId' => 0, 'singerIds' => [1]],
            ['id' => 3, 'name' => 'Test Name 3', 'year' => 2024, 'ownerId' => 0, 'singerIds' => [2]],
        ];

        public function test_GetAll()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getAll')->willReturn($this->albumData());

            $response = (new AlbumController($this->service($mock)))->getAlbums();

            $this->assertEquals(200, $response->status);
            $this->assertEquals($this->albums, $response->body);
            $this->assertArrayNotHasKey('artistId', $response->body[0]);
        }

        public function test_GetById()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn($this->albumData()[1]);

            $response = (new AlbumController($this->service($mock)))->getAlbum($this->request('GET', ['id' => '2']));

            $this->assertEquals(200, $response->status);
            $this->assertEquals($this->albums[1], $response->body);
        }

        public function test_GetById_negative()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(10)->willReturn(null);

            $response = (new AlbumController($this->service($mock)))->getAlbum($this->request('GET', ['id' => '10']));

            $this->assertEquals(404, $response->status);
            $this->assertEquals('No such album', $response->body['message']);
        }

        public function test_deleteAlbum()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 7, []));
            $mock->expects($this->once())->method('removeById')->with(2)->willReturn(true);
            $songs = $this->createMock(ISongsRepository::class);
            $songs->expects($this->once())->method('detachAlbum')->with(2);

            $response = (new AlbumController($this->service($mock, $songs)))->deleteAlbum($this->request('DELETE', ['id' => '2'], 7));

            $this->assertEquals(204, $response->status);
            $this->assertNull($response->body);
        }

        public function test_deleteAlbum_negative()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(10)->willReturn(null);
            $mock->expects($this->never())->method('removeById');
            $songs = $this->createMock(ISongsRepository::class);
            $songs->expects($this->never())->method('detachAlbum');

            $response = (new AlbumController($this->service($mock, $songs)))->deleteAlbum($this->request('DELETE', ['id' => '10'], 7));

            $this->assertEquals(404, $response->status);
            $this->assertEquals('No such album', $response->body['message']);
        }

        public function test_deleteAlbum_forbidden()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 1, []));
            $mock->expects($this->never())->method('removeById');
            $songs = $this->createMock(ISongsRepository::class);
            $songs->expects($this->never())->method('detachAlbum');

            $response = (new AlbumController($this->service($mock, $songs)))->deleteAlbum($this->request('DELETE', ['id' => '2'], 7));

            $this->assertEquals(403, $response->status);
            $this->assertEquals('Not the album owner', $response->body['message']);
        }

        public function test_deleteAlbum_admin_is_not_the_owner()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 1, []));
            $mock->expects($this->once())->method('removeById')->with(2)->willReturn(true);
            $songs = $this->createMock(ISongsRepository::class);
            $songs->expects($this->once())->method('detachAlbum')->with(2);

            $response = (new AlbumController($this->service($mock, $songs)))->deleteAlbum($this->request('DELETE', ['id' => '2'], 7, Role::ADMIN->value));

            $this->assertEquals(204, $response->status);
        }

        public function test_putAlbum()
        {
            $updated = ['id' => 2, 'name' => 'New', 'year' => 2024, 'ownerId' => 7, 'singerIds' => [1]];
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 7, [1]));
            $mock->method('put')->willReturnCallback(function (AlbumDto $model) use ($updated) {
                $this->assertEquals(2, $model->id);
                $this->assertEquals('New', $model->name);
                $this->assertNull($model->singerIds);

                return new AlbumData($updated['id'], $updated['name'], $updated['year'], $updated['ownerId'], $updated['singerIds']);
            });

            $response = (new AlbumController($this->service($mock)))->putAlbum($this->request('PUT', ['id' => '2', 'name' => 'New'], 7));

            $this->assertEquals(200, $response->status);
            $this->assertEquals($updated, $response->body);
        }

        public function test_putAlbum_negative()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(10)->willReturn(null);
            $mock->expects($this->never())->method('put');

            $response = (new AlbumController($this->service($mock)))->putAlbum($this->request('PUT', ['id' => '10', 'name' => 'New'], 7));

            $this->assertEquals(404, $response->status);
            $this->assertEquals('No such album', $response->body['message']);
        }

        public function test_putAlbum_forbidden()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 1, []));
            $mock->expects($this->never())->method('put');

            $response = (new AlbumController($this->service($mock)))->putAlbum($this->request('PUT', ['id' => '2', 'name' => 'New'], 7));

            $this->assertEquals(403, $response->status);
            $this->assertEquals('Not the album owner', $response->body['message']);
        }

        public function test_putAlbum_admin_is_not_the_owner()
        {
            $updated = ['id' => 2, 'name' => 'New', 'year' => 2024, 'ownerId' => 1, 'singerIds' => [1]];
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, '', 0, 1, [1]));
            $mock->expects($this->once())->method('put')->willReturn(
                new AlbumData($updated['id'], $updated['name'], $updated['year'], $updated['ownerId'], $updated['singerIds']),
            );

            $response = (new AlbumController($this->service($mock)))->putAlbum($this->request('PUT', ['id' => '2', 'name' => 'New'], 7, Role::ADMIN->value));

            $this->assertEquals(200, $response->status);
            $this->assertEquals($updated, $response->body);
        }

        public function test_putAlbum_empty_singerIds_clears_the_list()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('getById')->with(2)->willReturn(new AlbumData(2, 'Old', 2024, 7, [1]));
            $mock->method('put')->willReturnCallback(function (AlbumDto $model) {
                $this->assertSame([], $model->singerIds);

                return new AlbumData(2, 'Old', 2024, 7, []);
            });

            $response = (new AlbumController($this->service($mock)))->putAlbum($this->request('PUT', [
                'id' => '2', 'singerIds' => '',
            ], 7));

            $this->assertEquals(200, $response->status);
            $this->assertSame([], $response->body['singerIds']);
        }

        public function test_postAlbum()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('post')->willReturnCallback(function (AlbumDto $model) {
                $this->assertEquals('New', $model->name);
                $this->assertEquals([3], $model->singerIds);
                $this->assertEquals(2020, $model->year);
                $this->assertEquals(7, $model->ownerId);

                return new AlbumData(4, (string) $model->name, (int) $model->year, (int) $model->ownerId, $model->singerIds);
            });
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->with(3)->willReturn(new SingerData(3, 'Singer 3'));

            $response = (new AlbumController($this->service($mock, null, $singers)))->postAlbum($this->request('POST', [
                'name' => 'New', 'singerIds' => '3', 'year' => '2020', 'ownerId' => '1',
            ], 7));

            $this->assertEquals(201, $response->status);
            $this->assertEquals(4, $response->body['id']);
            $this->assertEquals('New', $response->body['name']);
            $this->assertEquals(7, $response->body['ownerId']);
            $this->assertEquals([3], $response->body['singerIds']);
            $this->assertArrayNotHasKey('artistId', $response->body);
        }

        public function test_postAlbum_empty_singerIds()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->method('post')->willReturnCallback(function (AlbumDto $model) {
                $this->assertSame([], $model->singerIds);

                return new AlbumData(4, 'New', 2020, 7, []);
            });
            $singers = $this->createMock(ISingersRepository::class);
            $singers->expects($this->never())->method('getById');

            $response = (new AlbumController($this->service($mock, null, $singers)))->postAlbum($this->request('POST', [
                'name' => 'New', 'year' => '2020', 'singerIds' => [],
            ], 7));

            $this->assertEquals(201, $response->status);
            $this->assertSame([], $response->body['singerIds']);
        }

        public function test_postAlbum_unknown_singer()
        {
            $mock = $this->createMock(IAlbumsRepository::class);
            $mock->expects($this->never())->method('post');
            $singers = $this->createMock(ISingersRepository::class);
            $singers->method('getById')->with(9)->willReturn(null);

            $response = (new AlbumController($this->service($mock, null, $singers)))->postAlbum($this->request('POST', [
                'name' => 'New', 'year' => '2020', 'singerIds' => '9',
            ], 7));

            $this->assertEquals(404, $response->status);
            $this->assertEquals('No such singer', $response->body['message']);
        }

        public function test_requestRules()
        {
            $this->assertTrue($this->request('GET', ['id' => '2'])->validate());
            $this->assertTrue($this->request('DELETE', ['id' => '2'])->validate());
            $this->assertTrue($this->request('PUT', ['id' => '2'])->validate());
            $this->assertTrue($this->request('POST', [
                'name' => 'New', 'year' => '2020',
            ])->validate());
            $this->assertTrue($this->request('POST', [
                'name' => 'New', 'year' => '2020', 'singerIds' => '',
            ])->validate());

            $missingId = $this->request('GET', []);
            $this->assertFalse($missingId->validate());
            $this->assertEquals(['id' => 'Field is required'], $missingId->validationMessages);

            $notInt = $this->request('PUT', ['id' => '1.5']);
            $this->assertFalse($notInt->validate());
            $this->assertEquals(['id' => 'Field must be int'], $notInt->validationMessages);

            $longName = $this->request('POST', [
                'name' => str_repeat('a', 21), 'year' => '2020',
            ]);
            $this->assertFalse($longName->validate());
            $this->assertEquals(['name' => 'Field length must be no more than 20'], $longName->validationMessages);

            $missingPost = $this->request('POST', []);
            $this->assertFalse($missingPost->validate());
            $this->assertEquals(['name' => 'Field is required'], $missingPost->validationMessages);

            $badIds = $this->request('PUT', ['id' => '2', 'singerIds' => '1,x']);
            $this->assertFalse($badIds->validate());
            $this->assertEquals(['singerIds' => 'Field must be ids'], $badIds->validationMessages);
        }

        public function test_singerIds_collapse_and_empty()
        {
            $collapsed = $this->request('POST', [
                'name' => 'New', 'year' => '2020', 'singerIds' => '1,3,1',
            ])->getModel();
            $this->assertSame([1, 3], $collapsed->singerIds);

            $fromArray = $this->request('PUT', [
                'id' => '2', 'singerIds' => ['3', '3', '12'],
            ])->getModel();
            $this->assertSame([3, 12], $fromArray->singerIds);

            $empty = $this->request('PUT', ['id' => '2', 'singerIds' => ''])->getModel();
            $this->assertSame([], $empty->singerIds);

            $missing = $this->request('PUT', ['id' => '2', 'name' => 'New'])->getModel();
            $this->assertNull($missing->singerIds);
        }

        public function test_pipeline_rejects_invalid_and_passes_valid()
        {
            $called = false;
            $rejected = (new MiddlewarePipeline([new ValidatorMiddleware()]))->handle(
                $this->request('GET', []),
                function () use (&$called) {
                    $called = true;

                    return new Response(200);
                },
            );
            $this->assertFalse($called);
            $this->assertEquals(400, $rejected->status);
            $this->assertEquals('Field is required', $rejected->body['id']);

            $accepted = (new MiddlewarePipeline([new ValidatorMiddleware()]))->handle(
                $this->request('POST', ['name' => 'New', 'year' => '2020']),
                fn(AlbumRequest $request) => new Response(200, $request->getModel()->name),
            );
            $this->assertEquals(200, $accepted->status);
            $this->assertEquals('New', $accepted->body);
        }

        public function test_router_matches_method_and_path()
        {
            $router = new Router([
                Route::createGet('/api/albums', fn() => 'get'),
                Route::createGet('/api/albums/all', fn() => 'all'),
                Route::createPost('/api/albums', fn() => 'post'),
                Route::createPut('/api/albums', fn() => 'put'),
                Route::createDelete('/api/albums', fn() => 'delete'),
            ]);

            $this->assertEquals('get', $router->findRequestHandler('GET', '/api/albums/')());
            $this->assertEquals('all', $router->findRequestHandler('GET', '/api/albums/all')());
            $this->assertEquals('post', $router->findRequestHandler('POST', '/api/albums')());
            $this->assertEquals('put', $router->findRequestHandler('PUT', '/api/albums')());
            $this->assertEquals('delete', $router->findRequestHandler('DELETE', '/api/albums')());
            $this->assertNull($router->findRequestHandler('GET', '/api/missing'));
            $withAuth = Route::createPost('/api/albums', fn() => 'post')->with([AuthMiddleware::class]);
            $this->assertEquals([AuthMiddleware::class], $withAuth->getMiddlewares());
            $this->assertEquals([], Route::createGet('/api/albums', fn() => 'get')->getMiddlewares());
        }

        private function service(
            IAlbumsRepository $albums,
            ?ISongsRepository $songs = null,
            ?ISingersRepository $singers = null,
        ): AlbumService {
            return new AlbumService(
                $albums,
                $songs ?? $this->createMock(ISongsRepository::class),
                $singers ?? $this->createMock(ISingersRepository::class),
            );
        }

        private function request(string $method, array $params, ?int $userId = null, ?string $role = null): AlbumRequest
        {
            $data = new stdClass();
            $data->params = $params;

            $request = new AlbumRequest($method, '/api/albums', $data);
            $request->userId = $userId;
            $request->role = $role;

            return $request;
        }

        /** @return AlbumData[] */
        private function albumData(): array
        {
            return array_map(
                static fn(array $row): AlbumData => new AlbumData(
                    $row['id'],
                    $row['name'],
                    $row['year'],
                    $row['ownerId'],
                    $row['singerIds'],
                ),
                $this->albums,
            );
        }
    }
