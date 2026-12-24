<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Support\TemplateDefaults;
use Illuminate\Database\Eloquent\Model;

/**
 * A WhatsApp message template (SET-05, US-012). approved_body is what is sent; body is the last saved text, waiting
 * for the provider's approval while it differs. Senders read the text through App\Support\MessageTemplates::approved().
 */
class MessageTemplate extends Model
{
    use Audited;

    public const APPROVED = 'approved';

    public const PENDING = 'pending';

    public const REJECTED = 'rejected';

    /** Status label and badge class, as the prototype (rejected: the red «مرفوض» badge). */
    public const STATUSES = [
        self::APPROVED => ['معتمد', 'st-ok'],
        self::PENDING => ['بانتظار الاعتماد', 'st-pending'],
        self::REJECTED => ['مرفوض', 'st-void'],
    ];

    public const BODY_MAX = 1000;

    protected $fillable = ['body', 'approved_body', 'is_active', 'approval_status', 'provider_template_id', 'version'];

    protected function casts(): array
    {
        return ['variables' => 'array', 'is_active' => 'boolean', 'version' => 'integer'];
    }

    public function canSwitchOff(): bool
    {
        return ! in_array($this->code, TemplateDefaults::ALWAYS_ON, true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->approval_status][0] ?? '—';
    }

    public function statusClass(): string
    {
        return self::STATUSES[$this->approval_status][1] ?? 'st-draft';
    }

    /** The variables written in a text, in order, once each: «{اسم_العميل}». */
    public static function variablesIn(string $text): array
    {
        preg_match_all('/\{[^{}]+\}/u', $text, $m);

        return array_values(array_unique($m[0]));
    }

    public function auditTitle(): string
    {
        return $this->code.' · '.$this->name;
    }

    protected function auditFields(): array
    {
        return ['body' => 'نص الرسالة', 'is_active' => 'مفعّل'];   // the test send writes its own line
    }
}
