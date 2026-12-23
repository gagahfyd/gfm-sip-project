<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'nama' => 'Staf Administrasi',
                'username' => 'admin',
                'role' => UserRole::StafAdministrasi,
                'env_key' => 'SEED_ADMIN_PASSWORD',
            ],
            [
                'nama' => 'Direktur',
                'username' => 'direktur',
                'role' => UserRole::Direktur,
                'env_key' => 'SEED_DIREKTUR_PASSWORD',
            ],
            [
                'nama' => 'Staf Penerima Lapangan',
                'username' => 'lapangan',
                'role' => UserRole::StafPenerimaLapangan,
                'env_key' => 'SEED_LAPANGAN_PASSWORD',
            ],
        ];

        $generatedCredentials = [];

        foreach ($accounts as $account) {
            if (User::where('username', $account['username'])->exists()) {
                continue;
            }

            $password = env($account['env_key']);

            if (! is_string($password) || $password === '') {
                if (! app()->environment(['local', 'testing']) || $this->command === null) {
                    throw new RuntimeException(
                        "Kredensial untuk {$account['username']} tidak tersedia di environment ({$account['env_key']}) dan tidak dapat disampaikan secara aman."
                    );
                }

                $password = Str::password(16);
                $generatedCredentials[] = [
                    'role' => $account['role']->value,
                    'username' => $account['username'],
                    'password' => $password,
                ];
            }

            User::create([
                'nama' => $account['nama'],
                'username' => $account['username'],
                'password' => Hash::make($password),
                'role' => $account['role'],
                'status' => true,
            ]);
        }

        if ($generatedCredentials !== [] && $this->command !== null) {
            $this->command->warn('Kredensial akun awal lokal (ditampilkan satu kali, simpan segera):');
            foreach ($generatedCredentials as $credential) {
                $this->command->line(" - [{$credential['role']}] {$credential['username']} : {$credential['password']}");
            }
        }
    }
}
