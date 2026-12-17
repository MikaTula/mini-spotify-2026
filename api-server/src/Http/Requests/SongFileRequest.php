<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Http\Request;

    class SongFileRequest extends Request
    {
        public function rules(): array
        {
            return [
                'id' => ['required', 'int'],
            ];
        }

        public function getModel(): object
        {
            return (object) ['id' => $this->songId()];
        }

        public function songId(): int
        {
            return (int) $this->data->params['id'];
        }

        public function range(): ?string
        {
            $header = $_SERVER['HTTP_RANGE'] ?? null;

            return is_string($header) && $header !== '' ? $header : null;
        }
    }
