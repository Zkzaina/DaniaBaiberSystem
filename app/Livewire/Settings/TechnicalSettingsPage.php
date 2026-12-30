<?php

namespace App\Livewire\Settings;

use App\Contracts\WhatsApp;
use App\Enums\Role;
use App\Events\WhatsAppConnected;
use App\Jobs\RunBackup;
use App\Livewire\Concerns\WithFormFeedback;
use App\Messaging\WhatsAppConnectionFailed;
use App\Models\Backup;
use App\Models\SystemErrorLog;
use App\Models\TechnicalSetting;
use App\Rules\PhoneNumber;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Backups\BackupRunner;
use App\Support\Digits;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * SET-11 · الإعدادات التقنية (US-013), SA only (A-02), also on Livewire's own requests.
 * - «واتساب»: provider, credentials (encrypted, never sent back: the fields stay empty with «محفوظ»), sender number.
 *   A provider change asks C-809 and stops sending until «اختبار الاتصال» succeeds.
 * - «النسخ الاحتياطي»: daily time and retention, «نسخة احتياطية الآن» (one at a time, BackupRunner), «تنزيل».
 * - «سجل أخطاء النظام»: the server errors, newest first; a tap shows the technical details.
 * Every save writes one audit line per changed field, without the credentials' values.
 */
class TechnicalSettingsPage extends Component
{
    use WithFormFeedback;

    public const TABS = ['whatsapp' => 'واتساب', 'backup' => 'النسخ الاحتياطي', 'errors' => 'سجل أخطاء النظام'];

    public const ERRORS_SHOWN = 100;

    #[Url]
    public string $tab = 'whatsapp';

    public string $wa_provider = '';

    /** Typed only to replace the saved value: never filled from the server (AC-3). */
    public string $wa_account_id = '';

    public string $wa_api_key = '';

    /** Meta's Phone Number ID; secret and never filled back from the server. */
    public string $wa_phone_number_id = '';

    public string $wa_sender = '';

    public string $backup_time = '';

    public string $backup_retention = '';

    /** The error whose details are open. */
    public ?int $errorId = null;

    public function boot(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === Role::SA, 403);
    }

    public function mount(): void
    {
        $this->show($this->tab);
        $this->fillSaved();
    }

    private function fillSaved(): void
    {
        Settings::forget();
        $this->wa_provider = (string) Settings::get('wa_provider');
        $this->wa_account_id = '';
        $this->wa_api_key = '';
        $this->wa_phone_number_id = '';
        $sender = Settings::get('wa_sender');
        $this->wa_sender = $sender ? Phone::format($sender) : '';
        $this->backup_time = AmmanTime::time((string) Settings::get('backup_time'));
        $this->backup_retention = (string) Settings::get('backup_retention');
    }

    public function show(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'whatsapp';
        $this->errorId = null;
        $this->resetErrorBag();
    }

    /* ---------- «واتساب» ---------- */

    /** #2 «حفظ» on «واتساب». C-809 first when the provider changes ($confirmed after «حفظ» in it). */
    public function saveWhatsApp(bool $confirmed = false): void
    {
        $changed = $this->wa_provider !== (string) Settings::get('wa_provider');
        $needsKeys = fn (string $key) => $changed || ! Settings::hasSecret($key);

        $this->validateForm([
            'wa_provider' => ['required', Rule::in(array_keys(Settings::PROVIDERS))],
            'wa_account_id' => [$needsKeys('wa_account_id') ? 'required' : 'nullable', 'string', 'max:200'],
            'wa_api_key' => [$needsKeys('wa_api_key') ? 'required' : 'nullable', 'string', 'max:500'],
            'wa_phone_number_id' => [$needsKeys('wa_phone_number_id') ? 'required' : 'nullable', 'string', 'max:100'],
            'wa_sender' => ['required', new PhoneNumber],
        ], [
            '*.required' => msg('E-001'),
            'wa_provider.in' => msg('E-001'),
            'wa_account_id.max' => msg('E-009', ['الحد' => 200]),
            'wa_api_key.max' => msg('E-009', ['الحد' => 500]),
            'wa_phone_number_id.max' => msg('E-009', ['الحد' => 100]),
        ]);

        if ($changed && ! $confirmed) {
            $this->dispatch('ask-provider');

            return;
        }

        try {
            DB::transaction(function () use ($changed) {
                $rows = [];
                if ($changed) {
                    $old = Settings::get('wa_provider');
                    Settings::put('wa_provider', $this->wa_provider);
                    Settings::put('wa_halted', '1');
                    $rows[] = ['wa_provider', Audit::row('مزوّد واتساب', $old ? Settings::PROVIDERS[$old] : null, Settings::PROVIDERS[$this->wa_provider])];
                }
                $keys = array_filter(['wa_account_id' => trim($this->wa_account_id), 'wa_api_key' => trim($this->wa_api_key), 'wa_phone_number_id' => trim($this->wa_phone_number_id)], 'strlen');
                foreach ($keys as $key => $value) {
                    Settings::put($key, Crypt::encryptString($value));
                }
                if ($keys) {
                    $rows[] = [array_key_first($keys), Audit::row('بيانات الربط', Audit::NONE, 'محفوظة')];   // never the values
                }
                $sender = Phone::parse($this->wa_sender);
                if ($sender !== Settings::get('wa_sender')) {
                    $old = Settings::get('wa_sender');
                    Settings::put('wa_sender', $sender);
                    $rows[] = ['wa_sender', Audit::row('رقم الإرسال', $old ? Phone::format($old) : null, Phone::format($sender))];
                }
                $this->audit($rows);
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->fillSaved();
        $this->formSaved();
        $this->toast(msg('S-001'));
    }

    /** #3 «اختبار الاتصال»: enabled when the credentials and the sender are saved. */
    public function testConnection(): void
    {
        Settings::forget();
        if (! $this->canTest()) {
            $this->toast(msg('E-814', ['السبب' => 'بيانات الربط ناقصة']), 'e', true);

            return;
        }

        try {
            $statuses = app(WhatsApp::class)->testConnection(
                (string) Settings::get('wa_provider'), (string) Settings::secret('wa_account_id'),
                (string) Settings::secret('wa_api_key'), (string) Settings::secret('wa_phone_number_id'), (string) Settings::get('wa_sender'),
            );
        } catch (WhatsAppConnectionFailed $e) {
            $this->toast(msg('E-814', ['السبب' => $e->getMessage()]), 'e', true);

            return;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-814', ['السبب' => msg('E-900')]), 'e', true);

            return;
        }

        Settings::put('wa_halted', '0');
        WhatsAppConnected::dispatch($statuses);   // SET-05 refreshes the templates' approval status (US-012)
        $this->toast(msg('S-809'));
    }

    public function canTest(): bool
    {
        return filled(Settings::get('wa_provider')) && Settings::hasSecret('wa_account_id')
            && Settings::hasSecret('wa_api_key') && Settings::hasSecret('wa_phone_number_id') && filled(Settings::get('wa_sender'));
    }

    /* ---------- «النسخ الاحتياطي» ---------- */

    /** #2 «حفظ» on «النسخ الاحتياطي». */
    public function saveBackup(): void
    {
        $this->backup_retention = trim(Digits::latin((string) $this->backup_retention));
        $this->validateForm([
            'backup_time' => ['required', new TimeField],
            'backup_retention' => ['required', function ($a, $v, $fail) {
                $v = trim((string) $v);
                if (! preg_match('/^\d{1,3}$/', $v) || (int) $v < 7 || (int) $v > 365) {
                    $fail(msg('E-008'));
                }
            }],
        ], ['*.required' => msg('E-001')]);

        $time = AmmanTime::parseTime($this->backup_time);
        $days = (string) (int) trim($this->backup_retention);
        $rows = [];
        if ($time !== Settings::get('backup_time')) {
            $rows[] = ['backup_time', Audit::row('وقت النسخ الاحتياطي اليومي', AmmanTime::time((string) Settings::get('backup_time')), AmmanTime::time($time))];
        }
        if ($days !== Settings::get('backup_retention')) {
            $rows[] = ['backup_retention', Audit::row('مدة الاحتفاظ بالنسخ بالأيام', (string) Settings::get('backup_retention'), $days)];
        }

        DB::transaction(function () use ($time, $days, $rows) {
            Settings::put('backup_time', $time);
            Settings::put('backup_retention', $days);
            $this->audit($rows);
        });

        $this->fillSaved();
        $this->formSaved();
        $this->toast(msg('S-001'));
    }

    /** #4 «نسخة احتياطية الآن»: refused while another backup holds the lock (AC-6). */
    public function backupNow(): void
    {
        $started = BackupRunner::start(auth()->user());
        if (! $started) {
            return;   // the button is disabled while a backup runs; the list shows the «جارية» line
        }

        [$backup, $owner] = $started;
        RunBackup::dispatchAfterResponse($backup->id, $owner);
        $this->toast(msg('S-810'));
    }

    /* ---------- «سجل أخطاء النظام» ---------- */

    /** #6: the technical details of one error. */
    public function showError(int $id): void
    {
        $this->errorId = SystemErrorLog::query()->whereKey($id)->exists() ? $id : null;
    }

    public function closeError(): void
    {
        $this->errorId = null;
    }

    /* ---------- ---------- */

    /** One audit line per changed field, on the setting's row («الإعدادات التقنية», opens SET-11). */
    private function audit(array $rows): void
    {
        foreach ($rows as [$key, $row]) {
            $setting = TechnicalSetting::query()->where('key', $key)->first();
            Audit::log(Audit::UPDATE, $setting, [$row]);
        }
    }

    public function render()
    {
        $data = ['providers' => Settings::PROVIDERS];

        if ($this->tab === 'whatsapp') {
            $data += [
                'saved' => Settings::hasSecret('wa_account_id') && Settings::hasSecret('wa_api_key') && Settings::hasSecret('wa_phone_number_id'),
                'halted' => filled(Settings::get('wa_provider')) && Settings::get('wa_halted') === '1',
                'canTest' => $this->canTest(),
            ];
        } elseif ($this->tab === 'backup') {
            $data += [
                'backups' => Backup::query()->latest('started_at')->latest('id')->get(),
                'running' => BackupRunner::running(),   // the lock, not the list: a line left by a run that died does not block
            ];
        } else {
            $data += [
                'errorLogs' => SystemErrorLog::query()->latest('occurred_at')->latest('id')->limit(self::ERRORS_SHOWN)->get(),
                'error' => $this->errorId ? SystemErrorLog::find($this->errorId) : null,
            ];
        }

        return view('livewire.settings.technical', $data)
            ->layout('components.layouts.app', ['title' => 'الإعدادات التقنية', 'screen' => 'SET-11']);
    }
}
