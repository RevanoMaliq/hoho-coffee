<?php

namespace App\Console\Commands;

use App\Models\GroupOrder;
use App\Models\Member;
use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('toko:hapus-contoh {--ya : Langsung hapus tanpa bertanya}')]
#[Description('Menghapus pesanan, pelanggan, dan akun contoh sebelum website dipakai sungguhan')]
class ClearDemoData extends Command
{
    public function handle(): int
    {
        $orders = Order::where('is_demo', true);
        $members = Member::where('is_demo', true);
        $accounts = User::where('email', 'like', '%@contoh.test');
        $this->line("Pesanan contoh: {$orders->count()}. Pelanggan contoh: {$members->count()}. Akun contoh: {$accounts->count()}.");
        if (! $this->option('ya') && ! $this->confirm('Hapus semuanya? Menu, gerai, voucher, dan pengaturan tidak ikut terhapus.')) {
            return self::SUCCESS;
        }
        GroupOrder::query()->delete();
        $deletedOrders = $orders->delete();
        $members->delete();
        $deletedAccounts = $accounts->delete();
        $this->info("{$deletedOrders} pesanan dan {$deletedAccounts} akun contoh dihapus.");
        if (! User::where('is_active', true)->exists()) {
            $this->warn('Belum ada akun untuk masuk ke panel. Buat dengan: php artisan toko:akun');
        }

        return self::SUCCESS;
    }
}
