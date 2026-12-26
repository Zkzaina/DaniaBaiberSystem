<?php

namespace App\Livewire\Freelancers\Concerns;

use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Freelancer;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * «تعطيل», «تفعيل» and «حذف» of a freelancer (US-021), the same from FRL-01 «⋮» and from the header card of FRL-03
 * (US-022). The page asks C-351 and C-002; after «حذف» each page does its own: FRL-01 stays, FRL-03 goes back to FRL-01.
 */
trait ManagesFreelancers
{
    use WithFormFeedback;

    /** The freelancer, or E-904. */
    private function findFreelancer(int $id): ?Freelancer
    {
        $f = Freelancer::find($id);
        if (! $f) {
            $this->toast(msg('E-904'), 'e');
        }

        return $f;
    }

    /** «تعطيل» (after C-351, asked in the page) and «تفعيل»: one audit line «تعطيل»/«تفعيل». */
    public function setActive(int $id, bool $active): void
    {
        $f = $this->findFreelancer($id);
        if (! $f || $f->is_active === $active) {
            return;
        }

        try {
            // a direct update: the line is «تعطيل» or «تفعيل», not a «تعديل» of the field
            Freelancer::whereKey($f->id)->update(['is_active' => $active, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
            Audit::log($active ? 'activate' : 'disable', $f, [Audit::row('الحالة', $active ? 'غير نشط' : 'نشط', $active ? 'نشط' : 'غير نشط')]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg($active ? 'S-353' : 'S-352', ['الاسم' => $f->name]));
    }

    /** «حذف», before C-002: E-351 when it has assignments (A-61), as the prototype. */
    public function canDelete(int $id): bool
    {
        $f = $this->findFreelancer($id);
        if ($f && $f->hasAssignments()) {
            $this->toast(msg('E-351'), 'e');

            return false;
        }

        return (bool) $f;
    }

    /**
     * «حذف» (after C-002): refused with E-351 when it has assignments or payables (A-61); else to the trash.
     * True when it went there: the page then says S-002.
     */
    protected function deleteFreelancer(int $id): bool
    {
        $f = $this->findFreelancer($id);
        if (! $f) {
            return false;
        }
        if ($f->hasAssignments()) {
            $this->toast(msg('E-351'), 'e');

            return false;
        }

        try {
            $f->delete();
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return false;
        }

        return true;
    }
}
