<?php

namespace App\Models\Concerns;

/**
 * For an Audited model whose form also changes data kept elsewhere (branch prices, photos): the extra rows join
 * the record's one «تعديل» line, and the record is saved even when none of its own columns changed, so its
 * version goes up (E-905). Use with Audited:
 * `use Audited, AuditsExtraRows { Audited::auditChangedRows as auditFieldRows; AuditsExtraRows::auditChangedRows insteadof Audited; }`.
 */
trait AuditsExtraRows
{
    /** Rows for the next «تعديل» line. */
    public array $extraAuditRows = [];

    public function withAuditRows(array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $this->extraAuditRows = [...$this->extraAuditRows, ...$rows];
        $this->original['updated_at'] = null;
        $this->updated_at = now();
    }

    protected function auditChangedRows(): array
    {
        $rows = [...$this->auditFieldRows(), ...$this->extraAuditRows];
        $this->extraAuditRows = [];

        return $rows;
    }
}
