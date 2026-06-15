<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use RuntimeException;

/**
 * Error de gestión de miembros con código + status HTTP, que se renderiza como
 * el JSON de error estándar del proyecto.
 */
final class MemberException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
    ) {
        parent::__construct($message);
    }

    public function toResponse(): HttpResponseException
    {
        return new HttpResponseException(response()->json([
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
            ],
        ], $this->status));
    }
}
