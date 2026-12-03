<?php

    declare(strict_types=1);

    namespace App\Http\Validators;

    class MaxLengthValidator implements IValidator
    {
        private int $maxLength;

        public function __construct(int $length)
        {
            $this->maxLength = $length;
        }

        public function isValid(string $fieldName, array $params): bool
        {
            if (!array_key_exists($fieldName, $params) || $params[$fieldName] === null) {
                return true;
            }

            return strlen((string) $params[$fieldName]) <= $this->maxLength;
        }
    }
