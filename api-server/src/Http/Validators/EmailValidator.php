<?php

    declare(strict_types=1);

    namespace App\Http\Validators;

    class EmailValidator implements IValidator
    {
        public function isValid(string $fieldName, array $params): bool
        {
            if (!array_key_exists($fieldName, $params) || $params[$fieldName] === null) {
                return true;
            }

            return filter_var($params[$fieldName], FILTER_VALIDATE_EMAIL) !== false;
        }
    }
