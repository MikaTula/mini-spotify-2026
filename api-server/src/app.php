<?php

    declare(strict_types=1);

    use App\Api\Controllers\AlbumController;
    use App\Api\Controllers\AuthController;
    use App\Api\Controllers\UserController;
    use App\DataAccess\AlbumsRepository;
    use App\DataAccess\FileSessionsRepository;
    use App\DataAccess\FileUsersRepository;
    use App\Http\Middleware\ActiveUserMiddleware;
    use App\Http\Middleware\AuthMiddleware;
    use App\Http\Middleware\IMiddleware;
    use App\Http\Middleware\MiddlewarePipeline;
    use App\Http\Middleware\ValidatorMiddleware;
    use App\Http\Routing\Route;
    use App\Http\Routing\Router;
    use App\Mail\ActivationMail;
    use App\Mail\SmtpMailer;
    use App\Utils\RequestUtils;

    $albumsRepository = new AlbumsRepository(dirname(__DIR__) . '/resources/input/albums.txt');
    $usersRepository = new FileUsersRepository(dirname(__DIR__) . '/resources/input/users.txt');
    $sessionsRepository = new FileSessionsRepository(dirname(__DIR__) . '/resources/input/sessions.txt');

    $activationMail = new ActivationMail(new SmtpMailer());
    $albumController = new AlbumController($albumsRepository);
    $authController = new AuthController($usersRepository, $sessionsRepository, $activationMail);
    $userController = new UserController($usersRepository, $sessionsRepository, $activationMail);

    $auth = [AuthMiddleware::class, ActiveUserMiddleware::class];
    $routes = [
        Route::createGet('/api/albums', [$albumController, 'getAlbum']),
        Route::createGet('/api/albums/all', [$albumController, 'getAlbums']),
        Route::createDelete('/api/albums', [$albumController, 'deleteAlbum'])->with($auth),
        Route::createPut('/api/albums', [$albumController, 'putAlbum'])->with($auth),
        Route::createPost('/api/albums', [$albumController, 'postAlbum'])->with($auth),

        Route::createPost('/api/auth/register', [$authController, 'register']),
        Route::createPost('/api/auth/login', [$authController, 'login']),
        Route::createGet('/api/auth/activate', [$authController, 'activate']),
        Route::createPost('/api/auth/logout', [$authController, 'logout'])->with($auth),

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
        AuthMiddleware::class => new AuthMiddleware($sessionsRepository),
        ActiveUserMiddleware::class => new ActiveUserMiddleware($usersRepository),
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

    if ($response->status !== 204 && $response->body !== null) {
        header('Content-Type: application/json');
        echo json_encode($response->body);
    }
