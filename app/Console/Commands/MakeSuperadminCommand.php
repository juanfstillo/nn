<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * The ONLY way to grant platform-owner (superadmin) access. No API endpoint
 * writes users.is_superadmin, by design.
 */
class MakeSuperadminCommand extends Command
{
    protected $signature = 'user:make-superadmin
        {email : Email del usuario}
        {--create : Crea el usuario si no existe}
        {--password= : Password al crear (si falta, se pide oculto por consola)}';

    protected $description = 'Marca un usuario como superadmin de la plataforma (dueño de la SaaS)';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            if (! $this->option('create')) {
                $this->error(sprintf('No existe un usuario con email %s. Usá --create para crearlo.', $email));

                return self::FAILURE;
            }

            $password = (string) ($this->option('password') ?? '');
            if ($password === '') {
                $password = (string) $this->secret('Password para el nuevo superadmin');
            }

            if (strlen($password) < 8) {
                $this->error('El password debe tener al menos 8 caracteres.');

                return self::FAILURE;
            }

            $user = User::query()->create([
                'name' => $email,
                'email' => $email,
                'password' => Hash::make($password),
                'company_id' => null,
            ]);
            $user->forceFill(['activated_at' => now()])->save();
        }

        $user->forceFill(['is_superadmin' => true])->save();

        $this->info(sprintf('%s ahora es superadmin de la plataforma.', $email));

        return self::SUCCESS;
    }
}
