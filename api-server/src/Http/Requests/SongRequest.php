<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Dto\SongDto;
    use App\Http\Request;
    use JsonMapper;

    class SongRequest extends Request
    {
        public function rules(): array
        {
            switch ($this->method) {
                case 'GET':
                case 'DELETE':
                    return [
                        'id' => ['required', 'int'],
                    ];

                case 'PUT':
                    return $this->withAlbumId([
                        'id' => ['required', 'int'],
                        'singerIds' => ['ids'],
                    ]);

                case 'POST':
                    return $this->withAlbumId([
                        'name' => ['required', 'max:80'],
                        'singerIds' => ['ids'],
                    ]);
            }

            return [];
        }

        public function getModel(): SongDto
        {
            return (new JsonMapper())->map((object) $this->paramsForMapper(), new SongDto());
        }

        private function withAlbumId(array $rules): array
        {
            if (array_key_exists('albumId', $this->data->params)) {
                $rules['albumId'] = ['int'];
            }

            return $rules;
        }
    }
