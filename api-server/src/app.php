<?php

    declare(strict_types=1);

    use App\Api\Controllers\AlbumController;
    use App\Api\Controllers\AuthController;
    use App\Api\Controllers\SingerController;
    use App\Api\Controllers\SongController;
    use App\Api\Controllers\UserController;
    use App\DataAccess\Provider\RepositoryType;
    use App\Http\Middleware\ActiveUserMiddleware;
    use App\Http\Middleware\AuthMiddleware;
    use App\Http\Middleware\GetTokenMiddleware;
    use App\Http\Middleware\IMiddleware;
    use App\Http\Middleware\MiddlewarePipeline;
    use App\Http\Middleware\ValidatorMiddleware;
    use App\Http\Routing\Route;
    use App\Http\Routing\Router;
    use App\Mail\ActivationMail;
    use App\Mail\SmtpMailer;
    use App\Service\AlbumService;
    use App\Service\AuthService;
    use App\Service\SingerService;
    use App\Service\SongFileService;
    use App\Service\SongService;
    use App\Service\TokenService;
    use App\Service\UserService;
    use App\Utils\RequestUtils;
    use Dotenv\Dotenv;

    Dotenv::createUnsafeImmutable(dirname(__DIR__))->safeLoad();

    $repositories = RepositoryType::fromEnv()->provider();
    $albumsRepository = $repositories->albums();
    $songsRepository = $repositories->songs();
    $singersRepository = $repositories->singers();
    $usersRepository = $repositories->users();
    $tokenRepository = $repositories->tokens();

    $tokenService = TokenService::fromEnv($tokenRepository);
    $activationMail = new ActivationMail(SmtpMailer::fromEnv());
    $userService = new UserService($usersRepository, $tokenService, $activationMail);
    $albumController = new AlbumController(new AlbumService($albumsRepository, $songsRepository, $singersRepository));
    $songFiles = new SongFileService($songsRepository, $repositories->songFiles(), dirname(__DIR__) . '/storage');
    $songController = new SongController(
        new SongService($songsRepository, $albumsRepository, $singersRepository, $songFiles),
        $songFiles,
    );
    $singerController = new SingerController(new SingerService($singersRepository, $albumsRepository, $songsRepository));
    $authController = new AuthController(new AuthService($userService, $tokenService));
    $userController = new UserController($userService);

    $auth = [AuthMiddleware::class, ActiveUserMiddleware::class];
    $mediaAuth = [GetTokenMiddleware::class, AuthMiddleware::class, ActiveUserMiddleware::class];
    $routes = [
        Route::createGet('/api/albums', [$albumController, 'getAlbum']),
        Route::createGet('/api/albums/all', [$albumController, 'getAlbums']),
        Route::createDelete('/api/albums', [$albumController, 'deleteAlbum'])->with($auth),
        Route::createPut('/api/albums', [$albumController, 'putAlbum'])->with($auth),
        Route::createPost('/api/albums', [$albumController, 'postAlbum'])->with($auth),

        Route::createGet('/api/songs/file', [$songController, 'getFile'])->with($mediaAuth),
        Route::createGet('/api/songs/stream', [$songController, 'getStream'])->with($mediaAuth),
        Route::createPost('/api/songs/file', [$songController, 'postFile'])->with($auth),
        Route::createGet('/api/songs', [$songController, 'getSong']),
        Route::createGet('/api/songs/all', [$songController, 'getSongs']),
        Route::createDelete('/api/songs', [$songController, 'deleteSong'])->with($auth),
        Route::createPut('/api/songs', [$songController, 'putSong'])->with($auth),
        Route::createPost('/api/songs', [$songController, 'postSong'])->with($auth),

        Route::createGet('/api/singers', [$singerController, 'getSinger']),
        Route::createGet('/api/singers/all', [$singerController, 'getSingers']),
        Route::createDelete('/api/singers', [$singerController, 'deleteSinger'])->with($auth),
        Route::createPut('/api/singers', [$singerController, 'putSinger'])->with($auth),
        Route::createPost('/api/singers', [$singerController, 'postSinger'])->with($auth),

        Route::createPost('/api/auth/register', [$authController, 'register']),
        Route::createPost('/api/auth/login', [$authController, 'login']),
        Route::createGet('/api/auth/activate', [$authController, 'activate']),
        Route::createPost('/api/auth/logout', [$authController, 'logout'])->with($auth),
        Route::createPost('/api/auth/revoke', [$authController, 'revoke'])->with($auth),

        Route::createGet('/api/users/all', [$userController, 'getUsers'])->with($auth),
        Route::createGet('/api/users/me', [$userController, 'getMe'])->with($auth),
        Route::createPut('/api/users/me', [$userController, 'putMe'])->with($auth),
        Route::createDelete('/api/users/me', [$userController, 'deleteMe'])->with($auth),
        Route::createGet('/api/users', [$userController, 'getUser'])->with($auth),
    ];

    $router = new Router($routes);
    $route = $router->findRoute(RequestUtils::getRequestMethod(), RequestUtils::getRequestPath());

    if ($route === null) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['message' => 'Page not found']);
        return;
    }

    /** @var array<string, IMiddleware> $available */
    $available = [
        GetTokenMiddleware::class => new GetTokenMiddleware(),
        AuthMiddleware::class => new AuthMiddleware($tokenService),
        ActiveUserMiddleware::class => new ActiveUserMiddleware($userService),
    ];

    $middlewares = [];
    foreach ($route->getMiddlewares() as $middlewareClass) {
        if (!isset($available[$middlewareClass])) {
            throw new RuntimeException('Unknown middleware ' . $middlewareClass);
        }
        $middlewares[] = $available[$middlewareClass];
    }
    $middlewares[] = new ValidatorMiddleware();

    $middlewaresPipeline = new MiddlewarePipeline($middlewares);

    $requestType = RequestUtils::getRequestType($route->getHandler());

    $request = new $requestType(
        RequestUtils::getRequestMethod(),
        RequestUtils::getRequestPath(),
        RequestUtils::getRequestData(),
    );

    $response = $middlewaresPipeline->handle($request, $route->getHandler());

    http_response_code($response->status);
    foreach ($response->headers as $name => $value) {
        header($name . ': ' . $value);
    }
    if ($response->file !== null) {
        $response->file->send();

        return;
    }

    if ($response->status !== 204 && $response->body !== null) {
        header('Content-Type: application/json');
        echo json_encode($response->body);
    }
