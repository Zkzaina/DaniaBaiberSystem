<?php

namespace Tests\Browser\Fixtures;

use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Branch;
use App\Models\User;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * A list used only by the EN-01e tests: the users table, with one filter of each kind.
 * Real lists (bookings, customers …) come with their stories.
 */
class DemoList extends Component
{
    use WithList;

    protected function listName(): string
    {
        return 'المستخدمون';
    }

    protected function listQuery(): Builder
    {
        return User::query()->with('branch');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable(),
            Column::make('phone', 'الرقم')->phone(),
            Column::make('role', 'الدور')->value(fn (User $u) => self::roles()[$u->role->value]),
            Column::make('branch', 'الفرع')->value(fn (User $u) => $u->branch?->name),
            Column::make('base_salary_fils', 'الراتب')->money()->sortable(),
            Column::make('created_at', 'تاريخ الإضافة')->date()->sortable(),
            Column::make('is_active', 'فعّال')->exportOnly(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['name', 'phone'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('role', 'الدور', self::roles()),
            Filter::one('branch_id', 'الفرع', Branch::orderBy('sort')->pluck('name', 'id')->all()),
            Filter::text('name', 'الاسم يحتوي'),
            Filter::flag('inactive', 'المعطّلون فقط', fn (Builder $q) => $q->where('is_active', false)),
            Filter::period('created_at', 'تاريخ الإضافة'),
        ];
    }

    public static function roles(): array
    {
        return [Role::SA->value => 'مدير النظام', Role::AD->value => 'المديرة', Role::EM->value => 'الموظفة', Role::WH->value => 'موظف المستودع'];
    }

    public function render()
    {
        return view('fixtures::demo-list');
    }
}
