<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Modules\Auth\Enums\RoleName;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    //Seed the application's database.
    
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);
        $admin->syncRoles([RoleName::Admin->value]);

        $users = collect([
            [
                'name' => 'Jane',
                'email' => 'jane@example.com',
            ],
            [
                'name' => 'Rohit',
                'email' => 'rohit@example.com',
            ],
        ]);
        
        $users->each(function ($data) {
        
            $user = User::factory()->create([
                ...$data,
                'password' => Hash::make('password123'),
            ]);
        
            $user->syncRoles([
                RoleName::User->value
            ]);
        });

        $this->call(ProductSeeder::class);
    }
}
