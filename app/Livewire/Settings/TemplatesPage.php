<?php

namespace App\Livewire\Settings;

use App\Contracts\WhatsApp;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Support\Audit;
use App\Support\Lists\Column;
use App\Support\MessageTemplates;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * SET-05 · قوالب الرسائل (US-012), SA and AD only (also on Livewire's own requests).
 * The list (search by name, sorted by code, no paging) and the template window: text with click-to-insert variables,
 * «مفعّل» (hidden for N-30 and N-31), «معاينة», «إرسال تجربة لرقمي», «حفظ» (C-804 when the text changes), «استعادة النص الأصلي».
 * A changed text waits for approval while the approved text keeps being sent (MessageTemplates::approved()).
 */
class TemplatesPage extends Component
{
    use WithList;

    /** The open window. */
    #[Locked]
    public ?int $openId = null;

    #[Locked]
    public int $openVersion = 0;

    public string $body = '';

    public bool $isActive = true;

    /** «معاينة»: the text with sample data, shown under the field. */
    public ?string $preview = null;

    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);
    }

    protected function listName(): string
    {
        return 'قوالب الرسائل';
    }

    protected function listQuery(): Builder
    {
        return MessageTemplate::query();
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'اسم القالب'),
            Column::make('code', 'رمز الإشعار')->sortable(),
            Column::make('recipient', 'المستلم'),
            Column::make('sent_when', 'متى يُرسل'),
            Column::make('approval_status', 'حالة الاعتماد'),
            Column::make('is_active', 'مفعّل'),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['name', 'code'];
    }

    protected function listDefaultSort(): array
    {
        return ['code', 'asc'];
    }

    protected function listPaged(): bool
    {
        return false;
    }

    protected function canExport(): bool
    {
        return false;
    }

    /* ---------- the window ---------- */

    /** #1: opens a template; E-904 when it no longer exists. */
    public function openTemplate(int $id): void
    {
        $t = MessageTemplate::find($id);
        if (! $t) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }
        $this->resetErrorBag();
        $this->openId = $t->id;
        $this->openVersion = $t->version;
        $this->body = $t->body;
        $this->isActive = $t->is_active;
        $this->preview = null;
    }

    public function closeTemplate(): void
    {
        $this->reset('openId', 'openVersion', 'body', 'isActive', 'preview');
        $this->resetErrorBag();
    }

    public function template(): ?MessageTemplate
    {
        return $this->openId ? MessageTemplate::find($this->openId) : null;
    }

    /** #2 «معاينة». */
    public function showPreview(): void
    {
        $this->preview = MessageTemplates::preview($this->body);
    }

    /** #5 «استعادة النص الأصلي»: the §8 text back into the field, not saved. */
    public function restoreOriginal(): void
    {
        if ($t = $this->template()) {
            $this->body = $t->default_body;
            $this->preview = null;
        }
    }

    /** #4 «حفظ». C-804 first when the text changed ($confirmed after «حفظ وإرسال للاعتماد»). */
    public function save(bool $confirmed = false): void
    {
        $t = $this->template();
        if (! $t) {
            $this->closeTemplate();
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        $body = trim($this->body);
        $this->validateForm(['body' => ['required', 'string', 'max:'.MessageTemplate::BODY_MAX]], [
            'body.required' => msg('E-001'),
            'body.max' => msg('E-009', ['الحد' => MessageTemplate::BODY_MAX]),
        ]);
        $unknown = array_values(array_diff(MessageTemplate::variablesIn($body), (array) $t->variables));
        if ($unknown) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['body' => msg('E-808', ['المتغير' => $unknown[0]])]);
        }

        $textChanged = $body !== $t->body;
        $active = $t->canSwitchOff() ? $this->isActive : true;
        if (! $textChanged && $active === $t->is_active) {
            $this->closeTemplate();

            return;
        }
        if ($textChanged && ! $confirmed) {
            $this->dispatch('ask-template-text');

            return;
        }

        try {
            $saved = DB::transaction(function () use ($t, $body, $textChanged, $active) {
                $fresh = MessageTemplate::query()->lockForUpdate()->find($t->id);
                if (! $fresh || $fresh->version !== $this->openVersion) {
                    return false;
                }
                $fresh->fill(['is_active' => $active, 'version' => $fresh->version + 1]);
                if ($textChanged) {
                    $fresh->body = $body;
                    $fresh->approval_status = $body === $fresh->approved_body ? MessageTemplate::APPROVED : MessageTemplate::PENDING;
                }
                $fresh->save();   // one audit line per changed field (Audited)

                return $fresh;
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $saved) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->closeTemplate();
        $this->formSaved();
        $this->toast(msg($saved->body !== $saved->approved_body ? 'S-805' : 'S-001'));
    }

    /** #3 «إرسال تجربة لرقمي»: the approved text with sample data to the user's own number, logged for MSG-01. */
    public function sendTest(): void
    {
        $t = $this->template();
        if (! $t) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }
        if ($t->approval_status !== MessageTemplate::APPROVED) {
            $this->toast(msg('E-809'), 'e', true);

            return;
        }
        $user = auth()->user();
        if (! $user->phone) {
            $this->toast(msg('E-722'), 'e', true);

            return;
        }

        try {
            $text = MessageTemplates::preview($t->approved_body);
            $id = app(WhatsApp::class)->send($user->phone, $text, $text);
            Message::create([
                'template_code' => $t->code, 'recipient_type' => 'user', 'recipient_id' => $user->id,
                'phone' => $user->phone, 'body' => $text, 'status' => Message::LOGGED, 'attempts' => 1,
                'provider_message_id' => $id,
            ]);
            Audit::log('test_send', $t, [Audit::row('إرسال تجربة', null, Phone::format($user->phone))]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg('S-806'));
    }

    /* ---------- the list ---------- */

    /** #7 «مفعّل» in the list; switching off is asked C-805 in the page first. N-30 and N-31 cannot be switched off. */
    public function setActive(int $id, bool $on): void
    {
        $t = MessageTemplate::find($id);
        if (! $t || ! $t->canSwitchOff()) {
            return;
        }
        if ($t->is_active !== $on) {
            $t->forceFill(['is_active' => $on, 'version' => $t->version + 1])->save();
        }
        $this->toast(msg('S-001'));
    }

    public function render()
    {
        return view('livewire.settings.templates', ['open' => $this->template()])
            ->layout('components.layouts.app', ['title' => 'قوالب الرسائل', 'screen' => 'SET-05']);
    }
}
