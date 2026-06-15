<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyRoleQuota;
use App\Models\Operator;
use App\Models\Planning;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\UserInvitation;
use App\Models\WorkModule;
use App\Support\RoleCatalog;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Genera (o limpia) datos de mockup para probar cada rol de una cuenta.
 *
 * NO toca los seeders existentes ni la data vieja: crea una empresa demo
 * aparte ("DEMO — Roles QA") con un user por rol, nómina de operarios y un
 * plan con tareas para hoy. Idempotente (limpia su corrida anterior antes de
 * recrear). `--clear` borra solo la data demo y vuelve a dejar lo de antes.
 *
 *   php artisan demo:roles          # crea/recrea la data demo
 *   php artisan demo:roles --clear  # borra solo la data demo
 */
class DemoRolesCommand extends Command
{
    protected $signature = 'demo:roles {--clear : Borra la data demo y sale}';

    protected $description = 'Data de mockup para probar cada rol (empresa demo aparte, no toca lo existente)';

    private const COMPANY_NAME = 'DEMO — Roles QA';

    private const PASSWORD = 'password';

    private const EMAIL_DOMAIN = '@demo.test';

    public function handle(): int
    {
        $this->clearDemo();

        if ($this->option('clear')) {
            $this->info('Data demo borrada. La data vieja queda intacta.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            $this->call('db:seed', ['--class' => PlannerImportBaselineSeeder::class, '--no-interaction' => true]);
            $this->seedDemo();
        });

        $this->printCredentials();

        return self::SUCCESS;
    }

    private function seedDemo(): void
    {
        $company = Company::query()->create([
            'name' => self::COMPANY_NAME,
            'license_expires_at' => now()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        // Cupos por rol (licencia). Con holgura para que el user "dev" (que toma
        // un asiento de cada rol) no deje los cupos al límite y se pueda seguir
        // probando la asignación de miembros.
        $roles = Role::query()->get()->keyBy('slug');
        foreach ([RoleCatalog::SEGUIMIENTO => 5, RoleCatalog::SUPERVISOR => 4, RoleCatalog::RRHH => 4, RoleCatalog::ENCARGADO => 4, RoleCatalog::OPERARIO => 100] as $slug => $quota) {
            CompanyRoleQuota::query()->create([
                'company_id' => $company->id,
                'role_id' => $roles[$slug]->id,
                'quota' => $quota,
            ]);
        }

        // Un user por rol (password = "password", ya activados).
        $usersByRole = [];
        foreach (array_keys(RoleCatalog::ALL) as $slug) {
            $user = User::query()->create([
                'name' => ucfirst($slug).' Demo',
                'email' => $slug.self::EMAIL_DOMAIN,
                'password' => Hash::make(self::PASSWORD),
                'company_id' => $company->id,
                'activated_at' => now(),
            ]);
            CompanyMembership::query()->create([
                'user_id' => $user->id,
                'role_id' => $roles[$slug]->id,
                'company_id' => $company->id,
            ]);
            $usersByRole[$slug] = $user;
        }

        // Usuario "dev" con TODOS los roles: la unión de permisos le da acceso
        // total dentro de la empresa para testear el flujo completo sin cambiar
        // de usuario. Como todas las memberships son de la misma empresa, no
        // necesita el header X-Company-Id.
        $dev = User::query()->create([
            'name' => 'Dev Demo (todos los roles)',
            'email' => 'dev'.self::EMAIL_DOMAIN,
            'password' => Hash::make(self::PASSWORD),
            'company_id' => $company->id,
            'activated_at' => now(),
        ]);
        foreach ($roles as $role) {
            CompanyMembership::query()->create([
                'user_id' => $dev->id,
                'role_id' => $role->id,
                'company_id' => $company->id,
            ]);
        }

        // Nómina de operarios: el user "operario" vinculado + dos más.
        $operarioRole = $roles[RoleCatalog::OPERARIO];
        $mainOperator = Operator::query()->create([
            'company_id' => $company->id,
            'user_id' => $usersByRole[RoleCatalog::OPERARIO]->id,
            'name' => 'Operario Demo',
            'email' => RoleCatalog::OPERARIO.self::EMAIL_DOMAIN,
            'dni' => 'DEMO-OP-1',
            'status' => Operator::STATUS_ACTIVE,
        ]);
        foreach (['Ana Pérez' => 'DEMO-OP-2', 'Luis Gómez' => 'DEMO-OP-3'] as $name => $dni) {
            $u = User::query()->create([
                'name' => $name,
                'email' => str_replace(' ', '.', strtolower($name)).self::EMAIL_DOMAIN,
                'password' => null,
                'company_id' => $company->id,
            ]);
            CompanyMembership::query()->create(['user_id' => $u->id, 'role_id' => $operarioRole->id, 'company_id' => $company->id]);
            Operator::query()->create([
                'company_id' => $company->id, 'user_id' => $u->id, 'name' => $name,
                'email' => str_replace(' ', '.', strtolower($name)).self::EMAIL_DOMAIN, 'dni' => $dni, 'status' => Operator::STATUS_ACTIVE,
            ]);
        }

        // Plan de la semana + módulo + asignaciones para hoy (así el operario ve
        // tareas, el encargado ve el plan y las métricas muestran números).
        $task = Task::query()->where('name', 'Tareas importadas')->firstOrFail();
        $planning = Planning::query()->create([
            'company_id' => $company->id,
            'name' => 'Semana demo',
            'date_from' => now()->startOfWeek()->toDateString(),
            'date_to' => now()->endOfWeek()->toDateString(),
            'status' => 'active',
            'created_by' => $usersByRole[RoleCatalog::ENCARGADO]->id,
        ]);
        $module = WorkModule::query()->create([
            'company_id' => $company->id,
            'planning_id' => $planning->id,
            'functional_name' => 'Limpieza turno mañana',
            'scheduled_date' => now()->toDateString(),
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
            'operator_id' => $mainOperator->id,
            'position' => 0,
        ]);
        $states = [Assignment::STATUS_PENDING, Assignment::STATUS_PENDING, Assignment::STATUS_COMPLETED];
        foreach ($states as $i => $status) {
            Assignment::query()->create([
                'company_id' => $company->id,
                'work_module_id' => $module->id,
                'position' => $i,
                'scheduled_date' => now()->toDateString(),
                'task_id' => $task->id,
                'source' => Assignment::SOURCE_MANUAL,
                'periodicity_type' => Assignment::PERIODICITY_WEEKLY,
                'operator_id' => $mainOperator->id,
                'status' => $status,
                'completed_at' => $status === Assignment::STATUS_COMPLETED ? now() : null,
            ]);
        }
    }

    private function clearDemo(): void
    {
        $company = Company::query()->where('name', self::COMPANY_NAME)->first();
        if ($company === null) {
            return;
        }

        $userIds = User::query()->where('company_id', $company->id)->pluck('id');

        Assignment::withTrashed()->where('company_id', $company->id)->forceDelete();
        WorkModule::withTrashed()->where('company_id', $company->id)->forceDelete();
        Planning::withTrashed()->where('company_id', $company->id)->forceDelete();
        Operator::withTrashed()->where('company_id', $company->id)->forceDelete();
        CompanyMembership::withTrashed()->where('company_id', $company->id)->forceDelete();
        CompanyRoleQuota::query()->where('company_id', $company->id)->delete();
        UserInvitation::query()->whereIn('user_id', $userIds)->delete();
        DB::table('personal_access_tokens')
            ->where('tokenable_type', User::class)
            ->whereIn('tokenable_id', $userIds)
            ->delete();
        User::query()->whereIn('id', $userIds)->forceDelete();
        $company->delete();
    }

    private function printCredentials(): void
    {
        $rows = [
            ['dev'.self::EMAIL_DOMAIN, 'TODOS', 'Acceso total dentro de la empresa (unión de los 6 roles). Para testear todo el flujo.'],
            ['owner'.self::EMAIL_DOMAIN, 'owner', 'Ve todo + asigna roles (POST /members). No edita ni ejecuta.'],
            ['seguimiento'.self::EMAIL_DOMAIN, 'seguimiento', 'Ve plan/operarios/tareas + métricas + import.'],
            ['supervisor'.self::EMAIL_DOMAIN, 'supervisor', 'Ve + asigna rrhh/encargado (POST /members).'],
            ['rrhh'.self::EMAIL_DOMAIN, 'rrhh', 'Gestiona la nómina de operarios (/api/operators).'],
            ['encargado'.self::EMAIL_DOMAIN, 'encargado', 'Crea/edita plannings, módulos y asignaciones.'],
            ['operario'.self::EMAIL_DOMAIN, 'operario', 'Ve SUS tareas en /me/assignments y las start/complete.'],
        ];

        $this->newLine();
        $this->info('Empresa demo: "'.self::COMPANY_NAME.'" (licencia activa, cupos cargados).');
        $this->info('Password de todos: "'.self::PASSWORD.'". No hace falta X-Company-Id (cada user es de una sola empresa).');
        $this->info('Para testear TODO el flujo sin cambiar de usuario, usá dev'.self::EMAIL_DOMAIN.'.');
        $this->table(['Email', 'Rol', 'Qué puede hacer'], $rows);
        $this->line('Login: POST /api/auth/token {email, password}. Para borrar: php artisan demo:roles --clear');
    }
}
