<?php

namespace App\Livewire\Settings;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Models\Media;
use App\Models\Setting;
use App\Rules\Amount;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\Digits;
use App\Support\Money;
use App\Support\Photos;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * SET-07 · الإعدادات العامة: fields 1 to 9 (US-010) and the «نقاط الولاء» section, fields 10 to 12 (US-011).
 * SA and AD only (also on Livewire's own requests). «حفظ» and «إلغاء» are enabled when something changed; a change of
 * the commission, henna or points values asks C-806 first and is kept with the time it takes effect (Settings::valueAt).
 * Each changed field writes its own audit line with the old and new value (§7.5).
 */
class GeneralSettingsPage extends Component
{
    use WithFormFeedback;
    use WithPhotos {
        WithPhotos::addPhoto as private queuePhoto;
    }

    public const LOGO_FIELD = 'logo';

    /** Field labels, as SET-07 names them; also the audit line labels. */
    public const LABELS = [
        'business_name' => 'اسم النشاط في المستندات',
        'commission_rate' => 'نسبة عمولة المناسبات',
        'henna_threshold' => 'حد نسبة الحنة اليومي',
        'henna_rate' => 'نسبة الحنة',
        'morning_summary_time' => 'وقت الملخص الصباحي',
        'event_reminder_time' => 'وقت تذكير يوم المناسبة',
        'alert_hours' => 'مهلة تنبيهات الحجوزات القريبة بالساعات',
        'auto_review_link' => 'إرسال رابط التقييم تلقائياً',
        'points_earn_amount' => 'مبلغ نقطة الولاء',
        'points_min_redeem' => 'أقل استبدال بالنقاط',
        'points_per_jod' => 'عدد النقاط مقابل الدينار',
    ];

    public string $business_name = '';

    public string $commission_rate = '';

    public string $henna_threshold = '';

    public string $henna_rate = '';

    public string $morning_summary_time = '';

    public string $event_reminder_time = '';

    public string $alert_hours = '';

    public bool $auto_review_link = true;

    public string $points_earn_amount = '';

    public string $points_min_redeem = '';

    public string $points_per_jod = '';

    /** key => version when the page opened (E-905). */
    #[Locked]
    public array $versions = [];

    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);
    }

    public function mount(): void
    {
        $this->ensureLogo();
        $this->fill($this->savedInputs());
        $this->versions = Settings::versions();
        $this->loadPhotos(self::LOGO_FIELD, Settings::row(Setting::LOGO), Setting::LOGO);
    }

    /** The saved values as the fields show them. */
    private function savedInputs(): array
    {
        Settings::forget();
        $s = Settings::all();

        return [
            'business_name' => (string) $s['business_name'],
            'commission_rate' => Settings::formatPercent((int) $s['commission_rate']),
            'henna_threshold' => Money::forInput((int) $s['henna_threshold']),
            'henna_rate' => Settings::formatPercent((int) $s['henna_rate']),
            'morning_summary_time' => AmmanTime::time((string) $s['morning_summary_time']),
            'event_reminder_time' => AmmanTime::time((string) $s['event_reminder_time']),
            'alert_hours' => (string) $s['alert_hours'],
            'auto_review_link' => $s['auto_review_link'] === '1',
            'points_earn_amount' => Money::forInput((int) $s['points_earn_amount']),
            'points_min_redeem' => (string) $s['points_min_redeem'],
            'points_per_jod' => (string) $s['points_per_jod'],
        ];
    }

    /** The delivered logo, seeded on first open so the first save does not fail with E-001. */
    private function ensureLogo(): void
    {
        $owner = Settings::row(Setting::LOGO);
        if (Media::of($owner, Setting::LOGO)->exists() || ! is_file($path = public_path(Settings::DEFAULT_LOGO))) {
            return;
        }
        Photos::store(new UploadedFile($path, basename($path), null, null, true), $owner, Setting::LOGO, 0, (int) auth()->id());
    }

    /* ---------- state of the form ---------- */

    /** The values the inputs would save, or null for a field that does not pass its rule. */
    private function values(): array
    {
        return [
            'business_name' => trim($this->business_name),
            'commission_rate' => ($v = Settings::parsePercent($this->commission_rate)) === null ? null : (string) $v,
            'henna_threshold' => ($v = Money::parse($this->henna_threshold)) === null ? null : (string) $v,
            'henna_rate' => ($v = Settings::parsePercent($this->henna_rate)) === null ? null : (string) $v,
            'morning_summary_time' => AmmanTime::parseTime($this->morning_summary_time),
            'event_reminder_time' => AmmanTime::parseTime($this->event_reminder_time),
            'alert_hours' => preg_match('/^\d{1,3}$/', trim($this->alert_hours)) ? (string) (int) trim($this->alert_hours) : null,
            'auto_review_link' => $this->auto_review_link ? '1' : '0',
            'points_earn_amount' => ($v = Money::parse($this->points_earn_amount)) === null ? null : (string) $v,
            'points_min_redeem' => self::wholeNumber($this->points_min_redeem),
            'points_per_jod' => self::wholeNumber($this->points_per_jod),
        ];
    }

    /** key => [old, new] for the fields that changed. */
    private function changes(): array
    {
        $saved = Settings::all();
        $changes = [];
        foreach ($this->values() as $key => $new) {
            if ($new !== null && $new !== (string) $saved[$key]) {
                $changes[$key] = [(string) $saved[$key], $new];
            }
        }

        return $changes;
    }

    private function logoChanged(): bool
    {
        return $this->removedPhotos !== [] || collect($this->photos[self::LOGO_FIELD] ?? [])->contains(fn ($p) => $p['id'] === null);
    }

    /** Whether «حفظ» and «إلغاء» are enabled: an input differs from what is saved. */
    public function dirty(): bool
    {
        if ($this->logoChanged()) {
            return true;
        }
        $saved = $this->savedInputs();
        foreach ($saved as $key => $value) {
            if ($this->{$key} !== $value) {
                return true;
            }
        }

        return false;
    }

    /** One photo only: a new one replaces the old (CMP-06 «استبدال»). */
    public function addPhoto(string $field, int $max = 1): void
    {
        $before = $this->photos[$field] ?? [];
        $this->photos[$field] = [];
        $this->queuePhoto($field, 1);
        if (($this->photos[$field] ?? []) === []) {
            $this->photos[$field] = $before;   // refused (E-010, E-011, E-013): the old logo stays

            return;
        }
        foreach ($before as $p) {
            if ($p['id']) {
                $this->removedPhotos[] = $p['id'];
            }
        }
    }

    /* ---------- actions ---------- */

    /** #1 «حفظ». C-806 first when field 3, 4, 5, 10, 11 or 12 changed ($confirmed after «حفظ» in it). */
    public function save(bool $confirmed = false): void
    {
        $this->alert_hours = trim(Digits::latin((string) $this->alert_hours));
        $this->validateForm([
            'business_name' => ['required', 'string', 'max:100'],
            'commission_rate' => ['required', $this->percentRule()],
            'henna_threshold' => ['required', Amount::positive()],
            'henna_rate' => ['required', $this->percentRule()],
            'morning_summary_time' => ['required', new TimeField],
            'event_reminder_time' => ['required', new TimeField],
            'alert_hours' => ['required', function ($a, $v, $fail) {
                if (! preg_match('/^\d{1,3}$/', trim((string) $v)) || (int) $v < 1 || (int) $v > 168) {
                    $fail(msg('E-008'));
                }
            }],
            'points_earn_amount' => ['required', Amount::positive()],
            'points_min_redeem' => ['required', $this->wholeRule()],
            'points_per_jod' => ['required', $this->wholeRule()],
        ], [
            '*.required' => msg('E-001'),
            'business_name.max' => msg('E-009', ['الحد' => 100]),
        ]);

        if (($this->photos[self::LOGO_FIELD] ?? []) === []) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages([self::LOGO_FIELD => msg('E-001')]);
        }

        $changes = $this->changes();
        $logo = $this->logoChanged();
        if (! $changes && ! $logo) {
            return;
        }

        if (! $confirmed && array_intersect_key($changes, array_flip(Settings::RATES))) {
            $this->dispatch('ask-rates');

            return;
        }

        try {
            $saved = DB::transaction(fn () => $this->store($changes, $logo));
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $saved) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->versions = Settings::versions();
        $this->fill($this->savedInputs());
        $this->formSaved();
        $this->toast(msg('S-001'));
    }

    /** False (nothing saved) when another user saved a changed key after the page opened. */
    private function store(array $changes, bool $logo): bool
    {
        $userId = (int) auth()->id();
        $rows = Setting::query()->whereIn('key', [...array_keys($changes), ...($logo ? [Setting::LOGO] : [])])
            ->lockForUpdate()->get()->keyBy('key');

        foreach (array_keys($changes) as $key) {
            if ((int) ($rows[$key]->version ?? 0) !== (int) ($this->versions[$key] ?? 0)) {
                return false;
            }
        }

        $now = now();
        foreach ($changes as $key => [$old, $new]) {
            $row = $rows[$key] ?? new Setting(['key' => $key, 'version' => 0]);
            $row->fill(['value' => $new, 'version' => (int) $row->version + 1, 'updated_by' => $userId])->save();

            if (in_array($key, Settings::RATES, true)) {
                DB::table('setting_history')->insert([
                    'key' => $key, 'old_value' => $old, 'new_value' => $new,
                    'effective_at' => $now, 'changed_by' => $userId, 'created_at' => $now,
                ]);
            }

            Audit::log(Audit::UPDATE, $row, [Audit::row(self::LABELS[$key], $this->shown($key, $old), $this->shown($key, $new))]);
        }

        if ($logo) {
            $owner = Settings::row(Setting::LOGO);
            $this->savePhotos(self::LOGO_FIELD, $owner, Setting::LOGO);
            Audit::log(Audit::UPDATE, $owner, [Audit::row('شعار النشاط', 'صورة', 'صورة جديدة')]);
        }

        Settings::forget();

        return true;
    }

    /** #2 «إلغاء», after C-001 in the page: the saved values come back. */
    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->fill($this->savedInputs());
        $this->removedPhotos = [];
        $this->loadPhotos(self::LOGO_FIELD, Settings::row(Setting::LOGO), Setting::LOGO);
        $this->formSaved();
    }

    /** A value as the screens show it, for the audit line. */
    private function shown(string $key, string $value): string
    {
        return match ($key) {
            'commission_rate', 'henna_rate' => Settings::formatPercent((int) $value).'%',
            'henna_threshold' => money((int) $value),
            'morning_summary_time', 'event_reminder_time' => AmmanTime::time($value),
            'auto_review_link' => $value === '1' ? 'نعم' : 'لا',
            'points_earn_amount' => money((int) $value),
            'points_min_redeem', 'points_per_jod' => $value.' نقطة',
            default => $value,
        };
    }

    /** A whole number of points, 1 or more (fields 11 and 12), as text; null otherwise (E-008). */
    private static function wholeNumber(string $input): ?string
    {
        $s = trim(Digits::latin($input));

        return preg_match('/^\d{1,6}$/', $s) && (int) $s >= 1 ? (string) (int) $s : null;
    }

    private function wholeRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (self::wholeNumber((string) $value) === null) {
                $fail(msg('E-008'));
            }
        };
    }

    private function percentRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (Settings::parsePercent((string) $value) === null) {
                $fail(msg('E-018'));
            }
        };
    }

    public function render()
    {
        return view('livewire.settings.general')
            ->layout('components.layouts.app', ['title' => 'الإعدادات العامة', 'screen' => 'SET-07']);
    }
}
