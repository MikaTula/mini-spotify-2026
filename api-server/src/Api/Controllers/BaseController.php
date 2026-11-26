<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Http\Response;
    use App\Http\ResponseCode;

    abstract class BaseController
    {
        public function successResponse(mixed $data = null, ResponseCode $status = ResponseCode::Ok): Response
        {
            return new Response($status->value, $data);
        }

        public function failResponse(ResponseCode $status, string $message): Response
        {
            return new Response($status->value, ['message' => $message]);
        }
    }
