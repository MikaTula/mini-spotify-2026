<?php

    declare(strict_types=1);

    namespace App\Http\Routing;

    class Route
    {
        /** @var callable $action */
        private $action;

        /** @var array<int, string> */
        private array $middlewares = [];

        public function __construct(private readonly string $method, private readonly string $path, callable $action)
        {
            $this->action = $action;
        }

        public static function create(string $method, string $path, callable $action): Route
        {
            return new self($method, $path, $action);
        }

        public static function createGet(string $path, callable $action): Route
        {
            return self::create('GET', $path, $action);
        }

        public static function createPost(string $path, callable $action): Route
        {
            return self::create('POST', $path, $action);
        }

        public static function createPut(string $path, callable $action): Route
        {
            return self::create('PUT', $path, $action);
        }

        public static function createDelete(string $path, callable $action): Route
        {
            return self::create('DELETE', $path, $action);
        }

        /**
         * @param  array<int, string>  $middlewares
         */
        public function with(array $middlewares): self
        {
            $this->middlewares = $middlewares;

            return $this;
        }

        /**
         * @return array<int, string>
         */
        public function getMiddlewares(): array
        {
            return $this->middlewares;
        }

        public function canHandle(string $method, string $path): bool
        {
            return $this->method === $method && rtrim($this->path, '/') === rtrim($path, '/');
        }

        public function getHandler(): callable
        {
            return $this->action;
        }
    }
