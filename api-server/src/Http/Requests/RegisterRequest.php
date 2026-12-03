<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Api\Models\UserModel;
    use App\Http\Request;
    use JsonMapper;
    use JsonMapper_Exception;

    class RegisterRequest extends Request
    {
        public function rules(): array
        {
            return [
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'min:4', 'max:72'],
            ];
        }

        /**
         * @throws JsonMapper_Exception
         */
        public function getModel(): UserModel
        {
            return new JsonMapper()->map((object) $this->data->params, new UserModel());
        }
    }
