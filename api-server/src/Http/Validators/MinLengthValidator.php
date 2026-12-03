<?php

    declare(strict_types=1);

    namespace App\Http\Validators;

    class MinLengthValidator implements IValidator
    {
        private int $minLength;

        public function __construct(int $length)
        {
            $this->minLength = $length;
        }

        public function isValid(string $fieldName, array $params): bool
        {
            if (!array_key_exists($fieldName, $params) || $params[$fieldName] === null) {
                return true;
            }

            return strlen((string) $params[$fieldName]) >= $this->minLength;
        }
    }
