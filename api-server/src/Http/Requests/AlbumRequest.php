<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Dto\AlbumDto;
    use App\Http\Request;
    use JsonMapper;

    class AlbumRequest extends Request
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
                    return [
                        'id' => ['required', 'int'],
                        'singerIds' => ['ids'],
                    ];

                case 'POST':
                    return [
                        'name' => ['required', 'max:20'],
                        'year' => ['required', 'int'],
                        'singerIds' => ['ids'],
                    ];
            }

            return [];
        }

        public function getModel(): AlbumDto
        {
            return (new JsonMapper())->map((object) $this->paramsForMapper(), new AlbumDto());
        }
    }
