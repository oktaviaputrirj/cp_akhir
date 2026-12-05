<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');
        $verifiedAt = now();

        $defaults = [
            [
                'name' => 'Dr. Siti Nur Aini, S.Kom., M.Kom.',
                'email' => 'demo.dosen@lab.test',
                'role' => 'dosen',
                'identifier' => '198204122008122001',
                'status' => 'aktif',
            ],
            [
                'name' => 'Budi Santoso, S.Kom.',
                'email' => 'demo.laboran@lab.test',
                'role' => 'laboran',
                'identifier' => 'LAB-001',
                'status' => 'aktif',
            ],
        ];

        foreach ($defaults as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'email_verified_at' => $verifiedAt,
                    'password' => $password,
                    'role' => $account['role'],
                    'identifier' => $account['identifier'],
                    'status' => $account['status'],
                    'rejection_reason' => null,
                ]
            );
        }
    }
}
