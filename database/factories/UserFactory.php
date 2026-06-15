<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * Solo-tests: a un user de fábrica CON empresa se le da membership de todos
     * los roles de esa empresa, para que los tests de lógica de negocio (que
     * preceden al RBAC) puedan operar el flujo completo. Los tests de permisos
     * usan users con `company_id => null` + membership explícita, así que no se
     * ven afectados. Los seeders de producción no usan la factory.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->company_id === null) {
                return;
            }

            foreach (Role::query()->pluck('id') as $roleId) {
                CompanyMembership::query()->firstOrCreate([
                    'user_id' => $user->id,
                    'role_id' => $roleId,
                    'company_id' => $user->company_id,
                ]);
            }
        });
    }

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'password',
            'remember_token' => Str::random(10),
            'company_id' => Company::query()->firstOrCreate(
                ['name' => 'Test Company'],
                ['name' => 'Test Company'],
            )->id,
        ];
    }
}
