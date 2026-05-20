<?php

declare(strict_types=1);

namespace App\Services\Planner;

use JsonSchema\Validator;

/**
 * Validates decoded Planner payloads against the versioned JSON Schema on disk.
 * Next version: add plan-import-v2.schema.json and a constructor argument or factory method.
 */
final class PlanJsonSchemaValidator
{
    public const VERSION = 'v1';

    private readonly object $schema;

    public function __construct()
    {
        $path = self::defaultSchemaPath();
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException('Plan import schema file not readable: ' . $path);
        }
        $decoded = json_decode($raw);
        if (! is_object($decoded)) {
            throw new \RuntimeException('Plan import schema file is not valid JSON: ' . $path);
        }
        $this->schema = $decoded;
    }

    private static function defaultSchemaPath(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'contracts' . DIRECTORY_SEPARATOR . 'plan-import-v1.schema.json';
    }

    /**
     * @param  array<string, mixed>  $data  Decoded JSON body (associative)
     * @return array{valid: bool, errors: list<array{path: string, message: string, keyword: string|null}>}
     */
    public function validate(array $data): array
    {
        $payload = json_decode(json_encode($data, JSON_THROW_ON_ERROR));

        $validator = new Validator;
        $validator->validate($payload, $this->schema);

        if ($validator->isValid()) {
            return ['valid' => true, 'errors' => []];
        }

        $errors = [];
        foreach ($validator->getErrors() as $error) {
            // Evaluamos si el constraint es un array u objeto para no romper PHP
            $constraint = $error['constraint'] ?? null;
            $keyword = null;
            if ($constraint !== null) {
                $keyword = is_array($constraint) || is_object($constraint)
                    ? json_encode($constraint)
                    : (string) $constraint;
            }

            // Hacemos lo mismo para property y message por pura seguridad
            $property = $error['property'] ?? '';
            $message = $error['message'] ?? '';

            $errors[] = [
                'path' => is_array($property) ? json_encode($property) : (string) $property,
                'message' => is_array($message) ? json_encode($message) : (string) $message,
                'keyword' => $keyword,
            ];
        }

        return ['valid' => false, 'errors' => $errors];
    }

    public function version(): string
    {
        return self::VERSION;
    }
}
