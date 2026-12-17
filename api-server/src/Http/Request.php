<?php

    declare(strict_types=1);

    namespace App\Http;

    use App\Http\Validators\EmailValidator;
    use App\Http\Validators\IdsValidator;
    use App\Http\Validators\IntValidator;
    use App\Http\Validators\MaxLengthValidator;
    use App\Http\Validators\MinLengthValidator;
    use App\Http\Validators\RequiredValidator;

    abstract class Request
    {
        /** @var array<string, string> */
        public array $validationMessages;

        public ?int $userId = null;

        public ?string $token = null;

        public ?string $role = null;

        public ?string $jti = null;

        public function __construct(
            public readonly string $method,
            public readonly string $path,
            public object $data,
        ) {}

        abstract public function rules(): array;

        abstract public function getModel(): object;

        public function validate(): bool
        {
            $this->validationMessages = [];

            foreach ($this->rules() as $field => $fieldRules) {
                foreach ($fieldRules as $rule) {
                    switch ($rule) {
                        case 'required':
                            if (!(new RequiredValidator())->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field is required';
                                return false;
                            }
                            break;

                        case 'int':
                            if (!(new IntValidator())->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field must be int';
                                return false;
                            }
                            break;

                        case 'ids':
                            if (!(new IdsValidator())->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field must be ids';
                                return false;
                            }
                            break;

                        case 'email':
                            if (!(new EmailValidator())->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field must be email';
                                return false;
                            }
                            break;

                        case stripos($rule, 'min:') !== false:
                            $minLength = (int) substr($rule, 4);
                            if (!(new MinLengthValidator($minLength))->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field length must be at least ' . $minLength;
                                return false;
                            }
                            break;

                        case stripos($rule, 'max:') !== false:
                            $maxLength = (int) substr($rule, 4);
                            if (!(new MaxLengthValidator($maxLength))->isValid($field, $this->data->params)) {
                                $this->validationMessages[$field] = 'Field length must be no more than ' . $maxLength;
                                return false;
                            }
                            break;
                    }
                }
            }

            return true;
        }

        /** @return array<string, mixed> */
        protected function paramsForMapper(): array
        {
            $params = $this->data->params;
            if (array_key_exists('singerIds', $params)) {
                $ids = IdsValidator::parse($params['singerIds']);
                if ($ids !== null) {
                    $params['singerIds'] = $ids;
                }
            }

            return $params;
        }
    }
