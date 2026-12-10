<?php

    declare(strict_types=1);

    namespace App\Http\Middleware;

    use App\Http\Request;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\UserService;

    readonly class ActiveUserMiddleware implements IMiddleware
    {
        public function __construct(private UserService $users) {}

        public function handle(Request $request, callable $next): Response
        {
            $user = $this->users->getById((int) $request->userId);
            if ($user === null) {
                return new Response(ResponseCode::Unauthorized->value, ['message' => 'Unauthorized']);
            }
            if (!$user->active) {
                return new Response(ResponseCode::Forbidden->value, ['message' => 'Need activate user']);
            }

            $request->role = $user->role;

            return $next($request);
        }
    }
