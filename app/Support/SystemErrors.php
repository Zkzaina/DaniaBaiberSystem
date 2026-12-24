<?php

namespace App\Support;

use App\Models\SystemErrorLog;
use Illuminate\Support\Str;
use Throwable;

/**
 * «سجل أخطاء النظام» (SET-11, NFR-20): every reported server error is kept with its time, source, message and
 * technical details. Passwords, tokens and provider keys are removed before anything is stored.
 * Registered in bootstrap/app.php (withExceptions → report). Writing must never raise a second error.
 */
final class SystemErrors
{
    public const MASK = '••••••••';

    private static bool $writing = false;

    public static function record(Throwable $e, ?string $source = null): ?SystemErrorLog
    {
        if (self::$writing) {
            return null;
        }
        self::$writing = true;

        try {
            return SystemErrorLog::create([
                'occurred_at' => now(),
                'source' => Str::limit($source ?? self::source(), 187),
                'message' => Str::limit(self::clean($e->getMessage() ?: class_basename($e)), 497),
                'details' => self::clean(self::details($e)),
            ]);
        } catch (Throwable) {
            return null;   // the database itself may be the problem: the application log still has the error
        } finally {
            self::$writing = false;
        }
    }

    /** The request («POST /settings/technical») or the console command. */
    private static function source(): string
    {
        if (app()->runningInConsole()) {
            $argv = $_SERVER['argv'] ?? [];

            return 'artisan '.($argv[1] ?? '');
        }
        $request = request();

        return $request ? $request->method().' /'.ltrim($request->path(), '/') : '—';
    }

    private static function details(Throwable $e): string
    {
        $lines = [];
        for ($x = $e; $x; $x = $x->getPrevious()) {
            $lines[] = get_class($x).': '.$x->getMessage();
            $lines[] = 'at '.$x->getFile().':'.$x->getLine();
            $lines[] = $x->getTraceAsString();
            $lines[] = '';
        }

        return Str::limit(implode("\n", $lines), 60000);
    }

    /** Removes the secrets the application knows and anything that looks like «password=…» or «token: …». */
    public static function clean(string $text): string
    {
        $known = array_filter([
            config('database.connections.mysql.password'),
            config('app.key'),
            config('mail.mailers.smtp.password'),
            ...self::providerKeys(),
        ], fn ($v) => is_string($v) && strlen($v) >= 4);

        foreach ($known as $secret) {
            $text = str_replace($secret, self::MASK, $text);
        }

        return preg_replace(
            '/((?:pass(?:word)?|pwd|secret|token|api[_-]?key|authorization|bearer|wa_api_key|wa_account_id)\s*["\']?\s*[:=]\s*["\']?)[^\s"\'&,;)]+/i',
            '$1'.self::MASK,
            $text,
        );
    }

    /** The saved WhatsApp credentials, decrypted, so they are removed even if a driver repeats them. */
    private static function providerKeys(): array
    {
        try {
            return array_map(fn ($k) => Settings::secret($k), Settings::SECRETS);
        } catch (Throwable) {
            return [];
        }
    }
}
