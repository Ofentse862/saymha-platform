<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['super_admin', 'Super administrator'], ['membership_reviewer', 'Membership reviewer'],
            ['volunteer_coordinator', 'Volunteer coordinator'], ['research_editor', 'Research editor'], ['content_editor', 'Content editor'], ['learning_admin', 'Learning administrator'],
        ] as [$k, $l]) {
            Role::updateOrCreate(['key' => $k], ['label' => $l, 'is_staff' => true]);
        }
    }
}
