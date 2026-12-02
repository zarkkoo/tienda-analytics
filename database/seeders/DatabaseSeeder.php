<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrador',
            'email' => 'admin@tienda.test',
            'password' => 'password',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        User::factory()->create([
            'name' => 'Cliente Demo',
            'email' => 'cliente@tienda.test',
            'password' => 'password',
            'address' => 'Calle Mayor 1',
            'city' => 'Madrid',
            'postal_code' => '28013',
        ]);

        $this->call([
            CatalogSeeder::class,
            DemoActivitySeeder::class,
        ]);
    }
}
