<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Color estable para assignments Tetris en API y persistencia opcional.
 *
 * **Fallback determinista (v1)** — sin mutar filas legado en BD:
 * - Clave primaria del hash: {@see $subTaskId} si es &gt; 0; si no {@see $taskId} (bulk / padre).
 * - Entrada: literal fija `planner.tetris.color.v1|s:{id}` o `...|t:{id}`.
 * - Salida: `crc32` (entero con signo en PHP), se toman los 24 bits bajos → `#RRGGBB` mayúsculas.
 *
 * Cualquier cambio a esta fórmula debe versionar el prefijo (`v2`, etc.) para no romper colores
 * ya vistos en clientes.
 */
final class AssignmentTetrisColor
{
    private const PREFIX = 'planner.tetris.color.v1|';

    /**
     * Patrón HTML hex de 6 dígitos; la API acepta mayúsculas o minúsculas y normaliza a mayúsculas.
     */
    public const HEX_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    public static function isValidHex(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return preg_match(self::HEX_PATTERN, $value) === 1;
    }

    /**
     * Normaliza a #RRGGBB mayúsculas o devuelve null si no es un hex válido.
     */
    public static function normalize(?string $value): ?string
    {
        if (! self::isValidHex($value)) {
            return null;
        }

        return strtoupper((string) $value);
    }

    /**
     * Color de respaldo cuando no hay color persistido (o es inválido en BD).
     */
    public static function deterministicFallbackHex(?int $subTaskId, ?int $taskId): string
    {
        $part = ($subTaskId !== null && $subTaskId > 0)
            ? 's:'.$subTaskId
            : 't:'.max(0, (int) ($taskId ?? 0));

        $u = crc32(self::PREFIX.$part) & 0xFFFFFF;

        return sprintf('#%06X', $u);
    }

    /**
     * Color mostrado en `/full` y respuestas: persistido válido o fallback determinista.
     */
    public static function displayHex(?string $storedHex, ?int $subTaskId, ?int $taskId): string
    {
        $normalized = self::normalize($storedHex);
        if ($normalized !== null) {
            return $normalized;
        }

        return self::deterministicFallbackHex($subTaskId, $taskId);
    }
}
