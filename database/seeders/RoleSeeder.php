<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('permissions.roles') as $k => $def) {
            $l = $def['label'];
            Role::updateOrCreate(['key' => $k], ['label' => $l, 'is_staff' => true]);
        }
    }
}
