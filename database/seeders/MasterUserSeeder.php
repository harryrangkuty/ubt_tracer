<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class MasterUserSeeder extends Seeder
{
    public function run(): void
    {
        // ===============================
        // MASTER SUPERADMIN (akun SSO SI-DARA, sama dengan SIA)
        // ===============================
        $superAdmins = [
            ['sso_id' => 1, 'identifier' => '250602', 'name' => 'Harry Rahman Rangkuti', 'email' => 'harryrahman2768@gmail.com', 'unit_id' => 1, 'type' => 2],
            ['sso_id' => 646, 'identifier' => '251203', 'name' => 'Rafli Zocky Leonard', 'email' => 'raflizocky@gmail.com', 'unit_id' => 1, 'type' => 2],
            ['sso_id' => 651, 'identifier' => '120704', 'name' => 'Rudyono', 'email' => 'rudylim89@gmail.com', 'unit_id' => 1, 'type' => 2],
        ];

        foreach ($superAdmins as $data) {
            $user = User::updateOrCreate(['identifier' => $data['identifier']], array_merge($data, ['photo' => null]));
            $user->syncRoles(['superadmin', 'administrator']);
            $user->active_role_id = $user->roles()->where('name', 'superadmin')->value('id');
            $user->save();
        }
    }
}
