<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Starting data (team decision, 22-12-2026): the two branches, one SA and one AD.
 * The phone numbers are made up. The password is not in the code: put SEED_PASSWORD in .env
 * (at least 8 characters with a letter and a number, E-953) before running «php artisan db:seed».
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('SEED_PASSWORD');
        if (strlen($password) < 8 || ! preg_match('/\pL/u', $password) || ! preg_match('/\d/', $password)) {
            throw new RuntimeException('Put SEED_PASSWORD in .env: at least 8 characters with a letter and a number.');
        }

        $souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
        Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);

        User::firstOrCreate(['phone' => '962790000001'], [
            'name' => 'مدير النظام', 'password' => $password, 'role' => Role::SA,
        ]);
        User::firstOrCreate(['phone' => '962790000002'], [
            'name' => 'المديرة', 'password' => $password, 'role' => Role::AD, 'branch_id' => $souq->id,
        ]);
        User::firstOrCreate(['phone' => '962790000004'], [
            'name' => 'موظف المستودع', 'password' => $password, 'role' => Role::WH,
        ]);
    }
}
