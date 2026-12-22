<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Rules\BirthDate;
use App\Services\ConsentTermRecipeService;
use App\Services\SiteContentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea un usuario desde la consola. En una instalación nueva, el primero debe ser el administrador:
 * al crearlo se suben los textos legales, community y las políticas de database/recipes (SiteContentService)
 * y los términos de aceptación de los formularios (ConsentTermRecipeService).
 *
 *   php artisan migrate → php artisan app:create-user
 *
 * La contraseña solo se pide de forma oculta: no hay opción para pasarla, quedaría en el historial.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Crea un usuario (por defecto, administrador) pidiendo sus datos';

    public function handle(SiteContentService $content, ConsentTermRecipeService $terms): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Este comando pide la contraseña: ejecútalo en una terminal interactiva.');

            return self::FAILURE;
        }

        $data = [
            'name'                  => $this->ask('Nombre'),
            'email'                 => mb_strtolower(trim((string) $this->ask('Correo'))),
            'birth_date'            => $this->ask('Fecha de nacimiento (AAAA-MM-DD)'),
            'password'              => $this->secret('Contraseña (no se muestra)'),
            'password_confirmation' => $this->secret('Repite la contraseña'),
            'role'                  => $this->choice('Rol', array_column(UserRole::cases(), 'value'), UserRole::Admin->value),
        ];

        // Mismas reglas que el registro de la web
        $validator = Validator::make($data, [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:' . User::class],
            'birth_date' => ['bail', 'required', new BirthDate],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // role, birth_date y email_verified_at no son asignables en masa. La contraseña la cifra el cast 'hashed'
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['role' => UserRole::from($data['role']), 'birth_date' => $data['birth_date'], 'email_verified_at' => now()])->save();

        $this->info("Usuario «{$user->name}» creado con el rol {$user->role->value} y el correo verificado.");

        // Instalación nueva: los textos del sitio necesitan un administrador. Solo crea los que falten
        if ($user->isAdmin() && User::admins()->count() === 1) {
            $this->info('Textos del sitio creados: ' . count($content->install()['created']));
            $this->info('Términos de los formularios: ' . (implode(', ', $terms->install()['created']) ?: 'ya estaban'));
        }

        return self::SUCCESS;
    }
}
