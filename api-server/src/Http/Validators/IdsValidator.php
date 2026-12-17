<?php

    declare(strict_types=1);

    namespace App\Http\Validators;

    class IdsValidator implements IValidator
    {
        public function isValid(string $fieldName, array $params): bool
        {
            if (!array_key_exists($fieldName, $params)) {
                return true;
            }

            return self::parse($params[$fieldName]) !== null;
        }

        /** @return int[]|null null when the value is not a list of ints */
        public static function parse(mixed $value): ?array
        {
            if ($value === null || $value === '' || $value === []) {
                return [];
            }

            if (is_string($value)) {
                $parts = explode(',', $value);
            } elseif (is_array($value)) {
                $parts = $value;
            } else {
                return null;
            }

            $ids = [];
            foreach ($parts as $part) {
                if (is_array($part) || is_object($part)) {
                    return null;
                }
                if (is_string($part)) {
                    $part = trim($part);
                }
                if ($part === '' || $part === null || !is_numeric($part)) {
                    return null;
                }

                $int = (int) $part;
                if ($int != (float) $part) {
                    return null;
                }
                if (!in_array($int, $ids, true)) {
                    $ids[] = $int;
                }
            }

            return $ids;
        }
    }
