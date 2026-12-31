<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Starting data (team decision, 22-12-2026): the two branches and the first accounts, SA, AD and WH.
 * The password is not in the code: put SEED_PASSWORD in .env (at least 8 characters with a letter and a number, E-953)
 * before running «php artisan db:seed».
 *
 * A development machine gets the three accounts with the made-up numbers below and that shared password.
 *
 * The real server (Zeina, 31-12-2026) gets each account with its holder's own number, from SEED_PHONE_SA, SEED_PHONE_AD and
 * SEED_PHONE_WH in .env. The number is the sign-in name, the SA's cannot be changed inside the system (SET-01 never lists
 * an SA), and the made-up numbers are in a public repository. SEED_PHONE_SA is required; an account whose number is left
 * empty is not made, and the SA adds it later from SET-01. There SEED_PASSWORD is only a first password: each of the
 * three chooses their own at the first sign-in (AUTH-03).
 */
class DatabaseSeeder extends Seeder
{
    /** The made-up numbers of a development machine. */
    public const PHONES = ['SA' => '962790000001', 'AD' => '962790000002', 'WH' => '962790000004'];

    public function run(): void
    {
        $password = (string) env('SEED_PASSWORD');
        if (strlen($password) < 8 || ! preg_match('/\pL/u', $password) || ! preg_match('/\d/', $password)) {
            throw new RuntimeException('Put SEED_PASSWORD in .env: at least 8 characters with a letter and a number.');
        }
        $real = app()->isProduction();
        $phones = array_map(fn (string $key) => self::phone($key, $real), array_combine(array_keys(self::PHONES), array_keys(self::PHONES)));

        $souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
        Branch::firstOrCreate(['name' => 'فرع المول'], ['sort' => 2]);

        $accounts = [
            'SA' => ['name' => 'مدير النظام', 'role' => Role::SA],
            'AD' => ['name' => 'المديرة', 'role' => Role::AD, 'branch_id' => $souq->id],
            'WH' => ['name' => 'موظف المستودع', 'role' => Role::WH],
        ];
        foreach (array_filter($phones) as $key => $phone) {
            User::firstOrCreate(['phone' => $phone], $accounts[$key] + ['password' => $password, 'must_change_password' => $real]);
        }
    }

    /** The number of one starting account in its stored form, or null when the real server leaves that account out. */
    private static function phone(string $key, bool $real): ?string
    {
        $given = trim((string) env('SEED_PHONE_'.$key));

        if ($given !== '') {
            return Phone::parse($given) ?? throw new RuntimeException("SEED_PHONE_{$key} in .env is not a mobile number, as 0791234567.");
        }
        if ($real && $key === 'SA') {
            throw new RuntimeException('Put SEED_PHONE_SA in .env: the mobile number of the system manager, who signs in with it.');
        }

        return $real ? null : self::PHONES[$key];
    }
}
