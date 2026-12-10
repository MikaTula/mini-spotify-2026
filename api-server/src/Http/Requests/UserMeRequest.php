<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Dto\UserDto;
    use App\Http\Request;
    use JsonMapper;
    use JsonMapper_Exception;

    class UserMeRequest extends Request
    {
        public function rules(): array
        {
            return [
                'email' => ['email', 'max:255'],
                'password' => ['min:4', 'max:72'],
            ];
        }

        /**
         * @throws JsonMapper_Exception
         */
        public function getModel(): UserDto
        {
            return new JsonMapper()->map((object) $this->data->params, new UserDto());
        }
    }
