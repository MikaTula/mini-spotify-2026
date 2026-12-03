<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Api\Models\UserModel;
    use App\Http\Request;
    use JsonMapper;

    class LoginRequest extends Request
    {
        public function rules(): array
        {
            return [
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'min:4', 'max:72'],
            ];
        }

        public function getModel(): UserModel
        {
            return (new JsonMapper())->map((object) $this->data->params, new UserModel());
        }
    }
