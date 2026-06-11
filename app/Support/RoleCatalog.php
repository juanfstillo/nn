<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Fixed role catalog. Slugs are stable identifiers used in code and seeds;
 * display names can change freely.
 */
final class RoleCatalog
{
    public const OWNER = 'owner';

    public const SEGUIMIENTO = 'seguimiento';

    public const SUPERVISOR = 'supervisor';

    public const RRHH = 'rrhh';

    public const ENCARGADO = 'encargado';

    public const OPERARIO = 'operario';

    public const ALL = [
        self::OWNER => 'Gerente de compras / Owner',
        self::SEGUIMIENTO => 'Responsable de seguimiento y control de servicio',
        self::SUPERVISOR => 'Supervisor de servicio',
        self::RRHH => 'Responsable RRHH',
        self::ENCARGADO => 'Encargado de servicio',
        self::OPERARIO => 'Operario',
    ];
}
