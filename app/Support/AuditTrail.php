<?php

namespace App\Support;

use App\Livewire\Settings\ReferenceListsPage;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\ImportJob;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Package;
use App\Models\Payable;
use App\Models\PayrollSheet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\TechnicalSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WebsiteContent;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * SET-10 · سجل التدقيق (US-017): how a line names its record («نوع السجل», «المرجع»), what it changed and the device.
 *
 * types() lists every audited record: its type name, the column that names it («a|b»: b when a is empty), and the screen that opens it.
 * A story that audits a new kind of record (customers, freelancers, payments …) adds it in types().
 */
final class AuditTrail
{
    /** «نوع السجل» of a line that is not about one record (an export, for example), as in the prototype. */
    public const GENERAL = 'عام';

    /**
     * @return array<string, array{0: string, 1: ?string, 2: ?Closure}> morph class => [type, name column (null: none), screen url]
     */
    public static function types(): array
    {
        $screen = fn (string $id) => url(Navigation::SCREENS[$id][1]);
        $types = [
            Booking::class => ['حجز', 'number', fn ($id) => route('bkg07', $id)],   // BKG-07 (US-048a)
            User::class => ['مستخدم', 'name', fn () => $screen('SET-01')],
            Branch::class => ['فرع', 'name', fn () => $screen('SET-03')],
            CashClosing::class => ['تسكير الصندوق', null, fn () => url(Navigation::SCREENS['FIN-04'][1])],   // US-068
            PayrollSheet::class => ['كشف الراتب', null, fn () => $screen('COM-01')],   // US-082: a statement's lines name the month
            Setting::class => ['الإعدادات العامة', null, fn () => $screen('SET-07')],   // US-010: the line names the field
            TechnicalSetting::class => ['الإعدادات التقنية', null, fn () => $screen('SET-11')],   // US-013
            Backup::class => ['نسخة احتياطية', null, fn () => $screen('SET-11').'?tab=backup'],   // US-013
            MessageTemplate::class => ['قالب رسالة', 'name', fn () => $screen('SET-05')],   // US-012
            WebsiteContent::class => ['محتوى الموقع', null, fn () => $screen('SET-12')],   // US-018
            ImportJob::class => ['استيراد بيانات', 'file_name', fn () => $screen('SET-08')],   // US-015-a
            Freelancer::class => ['فري لانسر', 'name', fn ($id) => route('frl03', $id)],   // US-021, FRL-03 (US-022)
            Customer::class => ['عميل', 'name|phone', fn ($id) => route('cus03', $id)],   // US-019, US-020: the phone when she has no name (A-60)
            Supplier::class => ['مورد', 'name', fn ($id) => route('sup03', $id)],   // US-031, SUP-03 (US-032)
            Service::class => ['خدمة', 'name', fn ($id) => route('cat02', $id)],   // US-023
            InventoryItem::class => ['غرض', 'name', fn ($id) => route('inv02', $id)],   // US-026
            Product::class => ['منتج', 'name', fn ($id) => route('inv04', $id)],   // US-027
            Kosha::class => ['كوشة', 'name', fn ($id) => route('cat04', $id)],   // US-024
            Package::class => ['باقة', 'name', fn ($id) => route('cat06', $id)],   // US-025
            Purchase::class => ['أمر شراء', 'number', fn ($id) => route('sup05', $id)],   // US-033
            Review::class => ['تقييم', null, fn ($id) => route('rev02', $id)],   // US-069 (written by the customer's link), REV-02 (US-070)
            Transaction::class => ['حركة مالية', 'number', fn () => $screen('FIN-01')],   // US-065
            Payable::class => ['مستحق', 'description', fn () => $screen('FIN-02')],   // US-066, US-067
            Commission::class => ['عمولة', null, fn () => $screen('COM-01')],   // US-045: the henna share of a day
            BookingItem::class => ['بند حجز', 'name_snapshot', fn ($id) => route('bkg07', BookingItem::query()->whereKey($id)->value('booking_id'))],   // US-047: the state of a sale's product
            Message::class => ['رسالة', null, fn () => $screen('MSG-01')],   // US-037-b, US-060: a message sent again
        ];
        foreach (ReferenceListsPage::TABS as $tab => [$class, $title]) {
            $types[$class] = [$title, 'name', fn () => $screen('SET-04').'?tab='.$tab];
        }

        return $types;
    }

    public static function typeLabel(?string $type): string
    {
        return $type === null ? self::GENERAL : (self::types()[$type][0] ?? Audit::NONE);
    }

    /** Whether the reference opens a screen (it may still show E-904 if the record was deleted since). */
    public static function linkable(AuditLog $line): bool
    {
        return $line->entity_id !== null && (self::types()[$line->entity_type][2] ?? null) !== null;
    }

    /** The record's screen, or null when it no longer exists or is in the recycle bin (E-904). */
    public static function url(AuditLog $line): ?string
    {
        [, , $url] = self::types()[$line->entity_type] ?? [null, null, null];
        if (! $url || $line->entity_id === null || ! $line->entity_type::query()->whereKey($line->entity_id)->exists()) {
            return null;
        }

        return $url($line->entity_id);
    }

    /**
     * «المرجع» as SQL: the booking number or the record's name, read from its table (deleted records too).
     * Used to show it, to search it (CMP-02) and to export it.
     */
    public static function refSql(): string
    {
        $pdo = DB::connection()->getPdo();
        $cases = '';
        foreach (self::types() as $class => [, $column]) {
            if ($column === null) {
                continue;
            }
            $table = (new $class)->getTable();
            $name = 'COALESCE('.implode(', ', array_map(fn (string $c) => "`{$table}`.`{$c}`", explode('|', $column))).')';
            $cases .= ' WHEN '.$pdo->quote($class)." THEN (SELECT {$name} FROM `{$table}` WHERE `{$table}`.`id` = `audit_logs`.`entity_id`)";
        }

        return "(CASE `audit_logs`.`entity_type`{$cases} END)";
    }

    /**
     * Every changed field with its old and new value. An export line shows its list, search and filters (CMP-11).
     *
     * @return list<array{field: string, from: string, to: string}>
     */
    public static function rows(AuditLog $line): array
    {
        $c = $line->changes;
        if (is_array($c) && isset($c['list'])) {
            return array_values(array_filter([
                Audit::row('القائمة', null, (string) $c['list']),
                filled($c['search'] ?? null) ? Audit::row('البحث', null, (string) $c['search']) : null,
                ! empty($c['filters']) ? Audit::row('الفلاتر', null, implode('، ', (array) $c['filters'])) : null,
            ]));
        }

        return AuditHistory::fieldRows($c);
    }

    /** «ملخص التغيير»: «الحقل: القديم ← الجديد», one per changed field (prototype). */
    public static function summary(AuditLog $line): array
    {
        return array_map(
            fn (array $r) => ($r['field'] !== Audit::NONE ? $r['field'].': ' : '').$r['from'].' ← '.$r['to'],
            self::rows($line),
        );
    }

    /** «الجهاز»: the address, then phone or computer and the browser, as in the prototype. */
    public static function device(AuditLog $line): string
    {
        $ua = (string) $line->device;
        $parts = array_filter([
            $line->ip,
            $ua === '' ? null : (preg_match('/Mobile|Android|iPhone|iPad/i', $ua) ? 'هاتف' : 'حاسوب'),
            $ua === '' ? null : (preg_match('/(Edg|Chrome|Firefox|Safari)\/[\d.]+/', $ua, $m) ? $m[0] : 'متصفح'),
        ]);

        return $parts ? implode(' · ', $parts) : Audit::NONE;
    }
}
