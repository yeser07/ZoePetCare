<?php

namespace Database\Seeders;

use App\Domain\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::table('roles')->upsert([
            ['id_rol' => RoleEnum::ADMINISTRADOR->value, 'nombre_rol' => 'Administrador', 'descripcion' => 'Acceso total'],
            ['id_rol' => RoleEnum::VETERINARIO->value, 'nombre_rol' => 'Veterinario', 'descripcion' => 'Acceso médico'],
            ['id_rol' => RoleEnum::GROOMING->value, 'nombre_rol' => 'Grooming', 'descripcion' => 'Acceso grooming'],
        ], ['id_rol'], ['nombre_rol', 'descripcion']);

        User::query()->updateOrCreate(['email' => 'admin@zoe.local'], [
            'name' => 'Admin',
            'apellido' => 'Zoe',
            'email' => 'admin@zoe.local',
            'id_rol' => RoleEnum::ADMINISTRADOR->value,
            'activo' => true,
            'password' => bcrypt('admin123'),
        ]);

        User::query()->updateOrCreate(['email' => 'grooming@zoe.local'], [
            'name' => 'Groom',
            'apellido' => 'Team',
            'email' => 'grooming@zoe.local',
            'id_rol' => RoleEnum::GROOMING->value,
            'activo' => true,
            'password' => bcrypt('groom123'),
        ]);
    }
}
