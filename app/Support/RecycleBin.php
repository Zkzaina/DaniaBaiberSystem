<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\ContractElement;
use App\Models\CostumeColor;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\OrganizationCategory;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use App\Models\Supplier;
use App\Models\ViolationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * SET-09 · سلة المحذوفات (US-016, BR-006, A-92): every record deleted from the interface, in one UNION ALL
 * query, and its restore. Nothing here deletes for good, and nothing expires (no Prunable, no scheduled cleanup).
 *
 * SOURCES lists the soft-deleted tables shown, as source => [kind, model]. The FSD's ten kinds are in KINDS;
 * the stories that build freelancers (US-021), suppliers, items (US-026), products, services (US-023), koshas
 * and packages add their model to SOURCES and their duplicate check to clash() (E-813).
 * «حذفه» is the user of the record's last «حذف» line in audit_logs, so every delete must write that line.
 */
final class RecycleBin
{
    /** The FSD's types, in its order (SET-09 «النوع»). */
    public const KINDS = [
        'booking' => 'حجز مسودة', 'customer' => 'عميل', 'freelancer' => 'فري لانسر', 'supplier' => 'مورد',
        'item' => 'غرض', 'product' => 'منتج', 'service' => 'خدمة', 'kosha' => 'كوشة', 'package' => 'باقة',
        'ref' => 'عنصر قائمة مرجعية',
    ];

    /** @var array<string, array{0: string, 1: class-string<Model>}> source => [kind, model] */
    public const SOURCES = [
        'booking' => ['booking', Booking::class],
        'customer' => ['customer', Customer::class],
        'freelancer' => ['freelancer', Freelancer::class],   // US-021
        'suppliers' => ['supplier', Supplier::class],   // US-031
        'services' => ['service', Service::class],   // US-023
        'inventory_items' => ['item', InventoryItem::class],   // US-026
        'products' => ['product', Product::class],   // US-027
        'koshas' => ['kosha', Kosha::class],   // US-024
        'packages' => ['package', Package::class],   // US-025
        'event_types' => ['ref', EventType::class],
        'organization_categories' => ['ref', OrganizationCategory::class],
        'costume_colors' => ['ref', CostumeColor::class],
        'contract_elements' => ['ref', ContractElement::class],
        'freelancer_roles' => ['ref', FreelancerRole::class],
        'violation_types' => ['ref', ViolationType::class],
    ];

    /** The kinds that can be in the bin today (the «النوع» filter). */
    public static function kinds(): array
    {
        $built = array_unique(array_column(self::SOURCES, 0));

        return array_filter(self::KINDS, fn ($k) => in_array($k, $built, true), ARRAY_FILTER_USE_KEY);
    }

    /**
     * One row per deleted record: entry_key («customer:5»), source, kind, record_id, label (the name, or the
     * booking number), number (phone or booking number, for search), deleted_at, deleted_by (user id).
     */
    public static function query(): QueryBuilder
    {
        $parts = [];
        foreach (self::SOURCES as $source => [$kind, $class]) {
            $model = new $class;
            $table = $model->getTable();
            [$label, $number] = match ($kind) {
                'booking' => ["$table.number", "$table.number"],
                'customer' => ["$table.name", "$table.phone"],
                'freelancer' => ["$table.name", "$table.whatsapp"],   // US-021
                'supplier' => ["$table.name", "$table.phone"],   // US-031
                'ref' => ["concat($table.name, ' (', ?, ')')", 'null'],
                default => ["$table.name", 'null'],
            };
            $by = DB::table('audit_logs')->select('user_id')
                ->where('entity_type', $model->getMorphClass())->whereColumn('entity_id', "$table.id")
                ->where('action', Audit::DELETE)->orderByDesc('id')->limit(1);

            $part = DB::table($table)
                ->selectRaw("concat(?, ':', $table.id) as entry_key, ? as source, ? as kind, $table.id as record_id", [$source, $source, $kind])
                ->selectRaw("$label as label", $kind === 'ref' ? [$class::LIST] : [])
                ->selectRaw("$number as number, $table.deleted_at as deleted_at")
                ->selectSub($by, 'deleted_by')
                ->whereNotNull("$table.deleted_at");
            if ($kind === 'booking') {
                $part->where("$table.status", BookingStatus::Draft->value);
            }
            $parts[] = $part;
        }

        $union = array_shift($parts);
        foreach ($parts as $p) {
            $union->unionAll($p);
        }

        return $union;
    }

    /** The deleted record behind an entry, or null when it is gone or no longer deleted. */
    public static function find(string $source, int $id): ?Model
    {
        $class = self::SOURCES[$source][1] ?? null;
        $record = $class ? $class::onlyTrashed()->find($id) : null;

        return $record && ($source !== 'booking' || $record->status === BookingStatus::Draft) ? $record : null;
    }

    /** How the record is named in C-808, S-808 and the list. */
    public static function name(string $source, Model $record): string
    {
        return match (self::SOURCES[$source][0]) {
            'booking' => $record->number,
            'customer' => filled($record->name) ? $record->name : ($record->phone ? Phone::format($record->phone) : Customer::NO_NAME),
            'ref' => $record->name.' ('.$record::LIST.')',
            default => (string) ($record->name ?? $record->getKey()),
        };
    }

    /**
     * The value a record in use already holds (E-813), or null: customer phone (BR-101), reference item name
     * within its list after the CMP-02 normalisation. Booking numbers are never reused.
     */
    public static function clash(string $source, Model $record): ?string
    {
        return match (self::SOURCES[$source][0]) {
            'customer' => $record->phone && Customer::query()->where('phone', $record->phone)->exists() ? Phone::format($record->phone) : null,
            'ref' => $record::nameTaken($record->name) ? $record->name : null,
            // US-021: a WhatsApp number belongs to one freelancer outside the trash (A-62)
            'freelancer' => Freelancer::query()->where('whatsapp', $record->whatsapp)->exists() ? Phone::format($record->whatsapp) : null,
            // US-031: a supplier name is used once outside the trash, after the CMP-02 folding (E-014)
            'supplier' => Supplier::nameTaken($record->name) ? $record->name : null,
            // US-023: a service name is used once outside the trash, after the CMP-02 folding (E-014)
            'service' => Service::nameTaken($record->name) ? $record->name : null,
            // US-026: an item name is used once outside the trash, after the CMP-02 folding (E-014)
            'item' => InventoryItem::nameTaken($record->name) ? $record->name : null,
            'product' => Product::nameTaken($record->name) ? $record->name : null,   // US-027
            'kosha' => Kosha::nameTaken($record->name) ? $record->name : null,   // US-024
            'package' => Package::nameTaken($record->name) ? $record->name : null,   // US-025
            default => null,
        };
    }

    /**
     * Puts the record back as it was. A booking brings back the lines deleted with it (same deleted_at);
     * a booking writes its own «استعادة» line, the other models write it themselves (Audited).
     */
    public static function restore(string $source, Model $record): void
    {
        DB::transaction(function () use ($source, $record) {
            if ($source === 'booking') {
                $at = $record->deleted_at;
                foreach (['items', 'assignments', 'payables', 'transactions', 'externalPayments'] as $relation) {
                    $record->{$relation}()->onlyTrashed()->where('deleted_at', $at)->get()->each->restore();
                }
                $record->restore();
                Audit::log(Audit::RESTORE, $record, [Audit::row(Audit::NONE, 'سلة المحذوفات', __('statuses.booking.'.$record->status->value))]);

                return;
            }
            $record->restore();
        });
    }
}
