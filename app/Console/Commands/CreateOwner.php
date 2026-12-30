<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('toko:akun {email? : Alamat email untuk masuk} {--nama= : Nama yang tampil di panel}')]
#[Description('Membuat akun pemilik, atau membuat kata sandi baru bila emailnya sudah terdaftar')]
class CreateOwner extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower((string) ($this->argument('email') ?? $this->ask('Email pemilik')));
        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('Alamat email belum benar.');

            return self::FAILURE;
        }

        $password = TemporaryPassword::make();
        $user = User::firstWhere('email', $email);
        if ($user) {
            $user->update(['password' => $password, 'must_change_password' => true, 'is_active' => true]);
            $this->info("Kata sandi {$user->name} diganti.");
        } else {
            $name = $this->option('nama') ?? $this->ask('Nama', 'Pemilik');
            User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => Role::Pemilik, 'is_active' => true, 'must_change_password' => true]);
            $this->info("Akun pemilik {$name} dibuat.");
        }
        $this->line('Masuk di: '.route('kelola.masuk'));
        $this->line("Email: {$email}");
        $this->line("Kata sandi sementara: {$password}");
        $this->line('Kata sandi ini harus diganti saat pertama kali masuk.');

        return self::SUCCESS;
    }
}
