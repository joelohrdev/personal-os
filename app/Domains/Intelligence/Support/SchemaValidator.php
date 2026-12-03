<?php

namespace App\Domains\Intelligence\Support;

/**
 * Checks a decoded model answer against the subset of JSON Schema we send: object, array,
 * string, integer, boolean and null types, required keys, no extra keys, enum, maxLength and
 * maxItems. Model output is never trusted, even with structured outputs on.
 */
class SchemaValidator
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function valid(mixed $value, array $schema): bool
    {
        $types = (array) ($schema['type'] ?? []);

        if ($types !== [] && ! in_array($this->typeOf($value), $types, true)) {
            return false;
        }

        if (isset($schema['enum']) && is_array($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return false;
        }

        if (is_string($value) && isset($schema['maxLength']) && mb_strlen($value) > (int) $schema['maxLength']) {
            return false;
        }

        if (is_array($value) && array_is_list($value) && $this->typeOf($value) === 'array') {
            if (isset($schema['maxItems']) && count($value) > (int) $schema['maxItems']) {
                return false;
            }

            $items = is_array($schema['items'] ?? null) ? $schema['items'] : [];

            foreach ($value as $item) {
                if (! $this->valid($item, $items)) {
                    return false;
                }
            }
        }

        if ($this->typeOf($value) === 'object' && is_array($value)) {
            /** @var array<string, array<string, mixed>> $properties */
            $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];

            foreach ((array) ($schema['required'] ?? []) as $key) {
                if (! array_key_exists((string) $key, $value)) {
                    return false;
                }
            }

            foreach ($value as $key => $item) {
                if (! isset($properties[$key]) || ! $this->valid($item, $properties[$key])) {
                    return false;
                }
            }
        }

        return true;
    }

    private function typeOf(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'number',
            is_string($value) => 'string',
            is_array($value) && ($value === [] || array_is_list($value)) => 'array',
            default => 'object',
        };
    }
}
