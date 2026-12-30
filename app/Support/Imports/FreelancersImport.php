<?php

namespace App\Support\Imports;

use App\Livewire\Freelancers\FreelancerForm;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Support\ArabicSearch;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;

/**
 * Freelancers (prototype columns), with FRL-02's rules: name (E-001, 100) and WhatsApp (E-001, E-002) required, at
 * least one role (E-353). A WhatsApp number already belonging to a freelancer, or repeated from an earlier row, is
 * «مكرر» (A-62); the first one in the file is kept. Roles are SET-04 names separated by commas: a name not in the
 * list is added to it, as «إضافة كدور جديد» does in FRL-02; a disabled role is not given (A-58). No usual fee.
 */
class FreelancersImport extends ImportKind
{
    public function label(): string
    {
        return 'الفري لانسرز';
    }

    public function screen(): string
    {
        return 'FRL-01';
    }

    public function columns(): array
    {
        return ['الاسم', 'رقم واتساب', 'الأدوار', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['الاسم', 'إلزامي'],
            ['رقم واتساب', 'إلزامي؛ الرقم الموجود يُتخطى كمكرر'],
            ['الأدوار', 'مفصولة بفاصلة، مثل: طبالة، عضو فرقة'],
        ];
    }

    /** The active freelancers: a disabled one would come back active. */
    public function rows(): iterable
    {
        foreach (Freelancer::query()->where('is_active', true)->with('roles')->orderBy('id')->lazy(500) as $f) {
            yield [(string) $f->name, Phone::format($f->whatsapp), $f->roles->pluck('name')->implode('، '), (string) $f->notes];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$name, $whatsapp, $roles, $notes] = $row;
        $errors = [];
        $parsed = $whatsapp !== '' ? Phone::parse($whatsapp) : null;

        if ($name === '') {
            $errors[] = [0, msg('E-001')];
        } elseif (mb_strlen($name) > 100) {
            $errors[] = [0, msg('E-009', ['الحد' => 100])];
        }

        if ($whatsapp === '') {
            $errors[] = [1, msg('E-001')];
        } elseif (! $parsed) {
            $errors[] = [1, msg('E-002')];
        } elseif (isset($seen[$parsed]) || Freelancer::query()->where('whatsapp', $parsed)->exists()) {
            $errors[] = [1, msg('IMP-DUP')];
        }
        if ($parsed) {
            $seen[$parsed] = true;
        }

        $names = self::roleNames($roles);
        if (array_filter($names, fn ($n) => mb_strlen($n) > FreelancerForm::ROLE_MAX)) {
            $errors[] = [2, msg('E-009', ['الحد' => FreelancerForm::ROLE_MAX])];
        } elseif (! array_filter($names, fn ($n) => self::role($n)?->is_active !== false)) {
            $errors[] = [2, msg('E-353')];   // none, or only disabled roles
        }

        if (mb_strlen($notes) > 1000) {
            $errors[] = [3, msg('E-009', ['الحد' => 1000])];
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        [$name, $whatsapp, $roles, $notes] = $row;

        $ids = [];
        foreach (self::roleNames($roles) as $roleName) {
            $role = self::role($roleName);
            if (! $role) {
                $role = Model::withoutEvents(fn () => FreelancerRole::create(['name' => $roleName, 'sort' => FreelancerRole::nextSort(), 'is_active' => true]));
                Audit::log('add_role', $role, [Audit::row('الدور', null, $roleName)]);
            }
            if ($role->is_active) {
                $ids[$role->id] = ['usual_fee_fils' => null];
            }
        }

        $freelancer = Freelancer::query()->create([
            'name' => $name, 'whatsapp' => Phone::parse($whatsapp), 'notes' => $notes !== '' ? $notes : null, 'is_active' => true,
        ]);
        $freelancer->roles()->sync($ids);
    }

    /** @return list<string> the distinct role names of a cell, split on Arabic or Latin commas */
    private static function roleNames(string $cell): array
    {
        $names = array_values(array_filter(array_map('trim', preg_split('/[،,]/u', $cell)), fn ($n) => $n !== ''));
        $out = [];
        foreach ($names as $n) {
            $out[ArabicSearch::fold($n)] ??= $n;
        }

        return array_values($out);
    }

    /** The SET-04 role with this name (letters folded as in the search), disabled ones included. */
    private static function role(string $name): ?FreelancerRole
    {
        return FreelancerRole::query()->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold($name)])->orderBy('id')->first();
    }
}
