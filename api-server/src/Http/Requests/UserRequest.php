<?php

    declare(strict_types=1);

    namespace App\Http\Requests;

    use App\Api\Models\UserModel;
    use App\Http\Request;
    use JsonMapper;
    use JsonMapper_Exception;

    class UserRequest extends Request
    {
        public function rules(): array
        {
            return [
                'id' => ['required', 'int'],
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
