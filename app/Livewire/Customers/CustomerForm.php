<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerSource;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Customer;
use App\Rules\PhoneNumber;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * CUS-02 · نموذج عميل (US-019): a window in two modes (FSD CUS-02).
 * - full (from CUS-01 and CUS-03, linked by US-020): every field;
 * - short (from the customer picker CMP-10): name and phone only; it returns with the customer chosen.
 * Open it with the browser event «open-customer-form» {id?, short?, text?, picker?}.
 * SA, AD and EM only (BR-004). A customer needs a name or a number (A-60); a number belongs to one customer
 * (BR-101, E-301, checked when the field is left and on «حفظ»); WhatsApp follows the phone (BR-100).
 */
class CustomerForm extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public bool $open = false;

    #[Locked]
    public bool $short = false;

    /** The customer being edited; null for «عميل جديد». */
    #[Locked]
    public ?int $customerId = null;

    /** The picker that opened the short mode: it receives the chosen customer. */
    #[Locked]
    public ?string $picker = null;

    /** E-301: the customer who already has the typed number («فتح ملفه»). */
    #[Locked]
    public ?int $duplicateId = null;

    public string $name = '';

    public string $phone = '';

    public string $whatsapp = '';

    public string $area = '';

    public string $source = '';

    public string $notes = '';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    #[On('open-customer-form')]
    public function openForm(?int $id = null, bool $short = false, string $text = '', ?string $picker = null): void
    {
        $this->resetErrorBag();
        $this->reset('name', 'phone', 'whatsapp', 'area', 'source', 'notes', 'duplicateId');
        $this->customerId = null;
        $this->short = $short;
        $this->picker = $picker;

        if ($id) {
            $customer = Customer::find($id);
            if (! $customer) {
                $this->toast(msg('E-904'), 'e');

                return;
            }
            $this->customerId = $customer->id;
            $this->keepVersion($customer);
            $this->name = (string) $customer->name;
            $this->phone = Phone::format($customer->phone);
            $this->whatsapp = Phone::format($customer->whatsapp);
            $this->area = (string) $customer->area;
            $this->source = (string) $customer->source?->value;
            $this->notes = (string) $customer->notes;
        } elseif (($text = trim($text)) !== '') {
            // from CMP-10: the search text fills the phone if it is a number, else the name
            Phone::parse($text) ? $this->phone = $text : $this->name = mb_substr($text, 0, 100);
        }

        $this->open = true;
    }

    /** C-301 «اختيار العميل» in the picker closes the short window (CMP-10). */
    #[On('close-customer-form')]
    public function closeForm(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    /** Field 2 left: E-002 for a wrong number, E-301 when another customer has it (BR-101). */
    public function checkPhone(): void
    {
        $this->resetErrorBag('phone');
        $this->duplicateId = null;
        if (trim($this->phone) === '') {
            return;
        }

        $phone = Phone::parse($this->phone);
        if (! $phone) {
            $this->addError('phone', msg('E-002'));

            return;
        }

        if ($other = $this->owner($phone)) {
            $this->duplicateId = $other->id;
            $this->addError('phone', msg('E-301', ['الاسم' => $other->displayName()]));
        }
    }

    /** The other customer (not in the trash) who has this number. */
    private function owner(string $phone): ?Customer
    {
        return Customer::where('phone', $phone)->when($this->customerId, fn ($q, $id) => $q->whereKeyNot($id))->first();
    }

    public function areas(): array
    {
        return Customer::query()->whereNotNull('area')->where('area', '!=', '')
            ->distinct()->orderBy('area')->limit(200)->pluck('area')->all();
    }

    /** #1 «حفظ». */
    public function save(): void
    {
        if (! $this->open) {
            return;
        }

        $this->name = trim($this->name);
        $this->validateForm([
            'name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', new PhoneNumber],
            'whatsapp' => $this->short ? [] : ['nullable', new PhoneNumber],
            'area' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::enum(CustomerSource::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.max' => msg('E-009', ['الحد' => 100]),
            'area.max' => msg('E-009', ['الحد' => 100]),
            'notes.max' => msg('E-009', ['الحد' => 1000]),
            'source' => msg('E-001'),
        ]);

        $phone = Phone::parse($this->phone);
        if ($this->name === '' && ! $phone) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['name' => msg('E-302')]);
        }

        if ($phone && ($other = $this->owner($phone))) {
            // from the picker the existing customer can be chosen instead (CMP-10, C-301)
            if ($this->short) {
                $this->dispatch('customer-exists', id: $other->id, name: $other->displayName(), picker: $this->picker);

                return;
            }
            $this->duplicateId = $other->id;
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['phone' => msg('E-301', ['الاسم' => $other->displayName()])]);
        }

        try {
            $customer = $this->customerId ? $this->update($phone) : $this->create($phone);
        } catch (UniqueConstraintViolationException) {
            // saved by someone else between the check and the save
            $other = $phone ? $this->owner($phone) : null;
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['phone' => msg('E-301', ['الاسم' => $other?->displayName() ?? ''])]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $customer) {
            return; // E-904 or E-905: the inputs stay in the window
        }

        $this->formSaved();
        $this->open = false;
        $this->toast(msg('S-301'));
        $this->dispatch('customer-saved', id: $customer->id, picker: $this->picker);
    }

    private function create(?string $phone): Customer
    {
        return Customer::create($this->values($phone, null));
    }

    private function update(?string $phone): ?Customer
    {
        $customer = Customer::find($this->customerId);
        if (! $customer) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }

        $customer->fill($this->values($phone, $customer));
        if (! $customer->isDirty()) {
            return $customer;
        }

        return $this->saveVersioned($customer) ? $customer : null;
    }

    /** The saved values. WhatsApp defaults to the phone, and follows it until it is edited (BR-100). */
    private function values(?string $phone, ?Customer $was): array
    {
        $values = ['name' => $this->name !== '' ? $this->name : null, 'phone' => $phone];
        if ($this->short) {
            return $values + ['whatsapp' => $was?->whatsapp ?? $phone];
        }

        $whatsapp = Phone::parse($this->whatsapp);
        $followed = $was && $was->whatsapp === $was->phone && $whatsapp === $was->whatsapp;

        return $values + [
            'whatsapp' => (! $whatsapp || $followed) ? $phone : $whatsapp,
            'area' => trim($this->area) !== '' ? trim($this->area) : null,
            'source' => $this->source !== '' ? $this->source : null,
            'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
        ];
    }

    public function render()
    {
        return view('livewire.customers.customer-form');
    }
}
