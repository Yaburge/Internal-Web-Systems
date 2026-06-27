<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use App\Models\UserType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create user types
        $admin = UserType::create(['name' => 'Admin']);
        $staff = UserType::create(['name' => 'Staff']);
        $user  = UserType::create(['name' => 'User']);

        // Create admin account
        $adminUser = User::create([
            'username'    => 'admin',
            'password'    => 'Admin@2024!',  // Will be auto-hashed
            'usertype_id' => $admin->id,
            'status'      => 1,
        ]);

        Profile::create([
            'fullname'   => 'System Administrator',
            'position'   => 'Administrator',
            'department' => 'IT',
            'user_id'    => $adminUser->id,
        ]);

        // Create demo staff
        $milesUser = User::create([
            'username'    => 'miles',
            'password'    => 'Miles@2024!',
            'usertype_id' => $staff->id,
            'status'      => 1,
        ]);

        Profile::create([
            'fullname'   => 'Miles Rodriguez',
            'position'   => 'IT Staff',
            'department' => 'Technical Support',
            'user_id'    => $milesUser->id,
        ]);
    }
}