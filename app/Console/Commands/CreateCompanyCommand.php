<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CompanyProvisioningService;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Platform-owner tool: registers a new client account (company + license +
 * quotas + invited Owner user) from the server console, with zero HTTP
 * attack surface. Same logic as POST /api/admin/companies.
 */
class CreateCompanyCommand extends Command
{
    protected $signature = 'company:create
        {name : Nombre de la empresa / cuenta}
        {--owner= : Email del owner de la cuenta (obligatorio)}
        {--owner-name= : Nombre del owner (default: el email)}
        {--expires= : Vencimiento de la licencia (YYYY-MM-DD; sin valor = sin vencimiento)}
        {--quota=* : Cupos por rol, formato slug:cantidad (ej. --quota=operario:20 --quota=supervisor:2)}';

    protected $description = 'Da de alta una cuenta cliente: company + licencia + cupos + owner invitado';

    public function handle(CompanyProvisioningService $provisioning): int
    {
        $ownerEmail = (string) $this->option('owner');

        if ($ownerEmail === '' || filter_var($ownerEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('--owner es obligatorio y debe ser un email válido.');

            return self::FAILURE;
        }

        $expires = $this->option('expires');
        if ($expires !== null && strtotime((string) $expires) === false) {
            $this->error('--expires debe ser una fecha válida (YYYY-MM-DD).');

            return self::FAILURE;
        }

        $quotas = [];
        foreach ((array) $this->option('quota') as $pair) {
            [$slug, $quota] = array_pad(explode(':', (string) $pair, 2), 2, null);

            if ($slug === null || $quota === null || ! ctype_digit($quota)) {
                $this->error(sprintf('Cupo inválido "%s". Formato esperado: slug:cantidad (ej. operario:20).', $pair));

                return self::FAILURE;
            }

            $quotas[$slug] = (int) $quota;
        }

        try {
            $company = $provisioning->create([
                'name' => (string) $this->argument('name'),
                'owner_email' => $ownerEmail,
                'owner_name' => $this->option('owner-name'),
                'license_expires_at' => $expires !== null ? (string) $expires : null,
                'quotas' => $quotas,
            ]);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Cuenta creada: #%d %s', $company->id, $company->name));
        $this->line(sprintf('Licencia: %s', $company->license_expires_at?->toDateString() ?? 'sin vencimiento'));
        $this->line(sprintf('Owner: %s (invitado, sin password hasta activar)', $ownerEmail));

        if ($company->roleQuotas->isNotEmpty()) {
            $this->table(
                ['Rol', 'Cupo'],
                $company->roleQuotas->map(fn ($q) => [$q->role?->slug, $q->quota])->all(),
            );
        }

        return self::SUCCESS;
    }
}
