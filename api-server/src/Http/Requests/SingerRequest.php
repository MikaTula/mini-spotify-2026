<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Dto\SingerDto;
    use App\Http\Request;
    use JsonMapper;

    class SingerRequest extends Request
    {
        public function rules(): array
        {
            switch ($this->method) {
                case 'GET':
                case 'DELETE':
                case 'PUT':
                    return [
                        'id' => ['required', 'int'],
                    ];

                case 'POST':
                    return [
                        'name' => ['required', 'max:80'],
                    ];
            }

            return [];
        }

        public function getModel(): SingerDto
        {
            return (new JsonMapper())->map((object) $this->data->params, new SingerDto());
        }
    }
