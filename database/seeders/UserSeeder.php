<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Seed initial internal user accounts for all three roles.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Staf Administrasi',
                'email' => 'admin@gfm.local',
                'role' => UserRole::StafAdministrasi,
                'env_key' => 'SEED_ADMIN_PASSWORD',
            ],
            [
                'name' => 'Direktur',
                'email' => 'direktur@gfm.local',
                'role' => UserRole::Direktur,
                'env_key' => 'SEED_DIREKTUR_PASSWORD',
            ],
            [
                'name' => 'Staf Penerima Lapangan',
                'email' => 'lapangan@gfm.local',
                'role' => UserRole::StafPenerimaLapangan,
                'env_key' => 'SEED_LAPANGAN_PASSWORD',
            ],
        ];

        $generatedCredentials = [];

        foreach ($accounts as $account) {
            if (User::where('email', $account['email'])->exists()) {
                continue;
            }

            $password = env($account['env_key']);

            if (! is_string($password) || $password === '') {
                if (! app()->environment(['local', 'testing']) || $this->command === null) {
                    throw new RuntimeException(
                        "Kredensial untuk {$account['email']} tidak tersedia di environment ({$account['env_key']}) dan tidak dapat disampaikan secara aman."
                    );
                }

                $password = Str::password(16);
                $generatedCredentials[] = [
                    'role' => $account['role']->value,
                    'email' => $account['email'],
                    'password' => $password,
                ];
            }

            User::create([
                'name' => $account['name'],
                'email' => $account['email'],
                'role' => $account['role'],
                'password' => $password,
                'email_verified_at' => now(),
            ]);
        }

        if ($generatedCredentials !== [] && $this->command !== null) {
            $this->command->warn('Kredensial akun awal lokal (ditampilkan satu kali, simpan segera):');
            foreach ($generatedCredentials as $credential) {
                $this->command->line(" - [{$credential['role']}] {$credential['email']} : {$credential['password']}");
            }
        }
    }
}
