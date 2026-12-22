<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

/**
 * CMP-01 · what each role sees in the bottom bar (phone) and the side menu (computer), read from the
 * prototype's NAV with its WF-101 fixes: AD and SA reach «أغراض المستودع» under «المخزون»; SA also gets
 * «المستودع» and «الإعدادات التقنية» (A-02, UC-03, UC-04). The same lists decide on the server which role
 * may open each screen (NFR-08). A screen built by a later story keeps its id, route name and address here.
 */
final class Navigation
{
    /** id => [title, address]; the route name is the id in lower case without the dash (dsh01). */
    public const SCREENS = [
        'DSH-01' => ['لوحة التحكم', '/dashboard'],
        'DSH-02' => ['يومي', '/today'],
        'BKG-01' => ['الحجوزات', '/bookings'],
        'BKG-02' => ['حجز جديد', '/bookings/new'],
        'ORG-02' => ['إصدار التنظيمات', '/organisation'],
        'CAL-01' => ['التقويم', '/calendar'],
        'CUS-01' => ['العملاء', '/customers'],
        'FRL-01' => ['الفري لانسرز', '/freelancers'],
        'FIN-01' => ['الإيرادات', '/finance/income'],
        'FIN-02' => ['المدفوعات', '/finance/payments'],
        'FIN-04' => ['الصندوق اليومي والتسكير', '/finance/cash-box'],
        'INV-01' => ['الأغراض', '/stock/items'],
        'INV-03' => ['المنتجات', '/stock/products'],
        'INV-05' => ['المخزون الخارجي', '/stock/external'],
        'INV-06' => ['مهام المستودع', '/stock/tasks'],
        'WH-01' => ['مهامي', '/warehouse'],
        'WH-04' => ['الشحنات الواردة', '/warehouse/shipments'],
        'WH-06' => ['أغراض المستودع', '/warehouse/items'],
        'SUP-01' => ['الموردون', '/suppliers'],
        'SUP-04' => ['المشتريات', '/purchases'],
        'CAT-01' => ['الخدمات', '/catalogue/services'],
        'CAT-03' => ['الكوشات', '/catalogue/koshas'],
        'CAT-05' => ['الباقات', '/catalogue/packages'],
        'REV-01' => ['التقييمات', '/reviews'],
        'RPT-01' => ['مركز التقارير', '/reports'],
        'COM-01' => ['العمولات الشهرية', '/commissions'],
        'MSG-01' => ['سجل الرسائل', '/messages'],
        'SET-01' => ['المستخدمون', '/settings/users'],
        'SET-03' => ['الفروع', '/settings/branches'],
        'SET-04' => ['القوائم المرجعية', '/settings/lists'],
        'SET-05' => ['قوالب الرسائل', '/settings/templates'],
        'SET-06' => ['نموذج العقد وشروطه', '/settings/contract'],
        'SET-07' => ['الإعدادات العامة', '/settings/general'],
        'SET-08' => ['استيراد البيانات', '/settings/import'],
        'SET-12' => ['محتوى الموقع', '/settings/website'],
        'SET-09' => ['سلة المحذوفات', '/settings/recycle-bin'],
        'SET-10' => ['سجل التدقيق', '/settings/audit'],
        'SET-11' => ['الإعدادات التقنية', '/settings/technical'],
        'AUTH-04' => ['حسابي', '/account'],
        'NTF-01' => ['الإشعارات', '/notifications'],
        'GEN-01' => ['البحث العام', '/search'],
    ];

    /** Bottom bar on a phone: [screen, label, icon]; MORE opens the rest of the menu. */
    private const BAR = [
        'AD' => [['DSH-01', 'لوحة التحكم', 'dash'], ['BKG-01', 'الحجوزات', 'list'], ['BKG-02', 'حجز جديد', 'plus'], ['CAL-01', 'التقويم', 'cal'], ['MORE', 'المزيد', 'menu']],
        'EM' => [['DSH-02', 'يومي', 'sun'], ['BKG-01', 'الحجوزات', 'list'], ['BKG-02', 'حجز جديد', 'plus'], ['CAL-01', 'التقويم', 'cal'], ['MORE', 'المزيد', 'menu']],
        'WH' => [['WH-01', 'مهامي', 'check'], ['WH-04', 'الشحنات', 'ship'], ['WH-06', 'أغراض المستودع', 'ware'], ['CAL-01', 'التقويم', 'cal'], ['AUTH-04', 'حسابي', 'user']],
    ];

    /** Side menu on a computer, and «المزيد» on a phone: [group title or null, items]. */
    private const MENU_AD = [
        [null, [['DSH-01', 'لوحة التحكم', 'dash']]],
        ['الحجوزات', [['BKG-01', 'قائمة الحجوزات', 'list'], ['BKG-02', 'حجز جديد', 'plus'], ['ORG-02', 'إصدار التنظيمات', 'doc'], ['DSH-02', 'الملخص اليومي', 'sun']]],
        [null, [['CAL-01', 'التقويم', 'cal'], ['CUS-01', 'العملاء', 'people'], ['FRL-01', 'الفري لانسرز', 'drum']]],
        ['المالية', [['FIN-01', 'الإيرادات', 'money'], ['FIN-02', 'المدفوعات', 'money'], ['FIN-04', 'الصندوق اليومي', 'box']]],
        ['المخزون', [['INV-01', 'الأغراض', 'box'], ['INV-03', 'المنتجات', 'gift'], ['INV-05', 'المخزون الخارجي', 'truck'], ['INV-06', 'مهام المستودع', 'ware'], ['WH-06', 'أغراض المستودع', 'ware']]],
        ['الموردون والمشتريات', [['SUP-01', 'الموردون', 'truck'], ['SUP-04', 'المشتريات', 'ship']]],
        ['الكتالوج', [['CAT-01', 'الخدمات', 'tag'], ['CAT-03', 'الكوشات', 'star'], ['CAT-05', 'الباقات', 'gift']]],
        [null, [['REV-01', 'التقييمات', 'star'], ['RPT-01', 'التقارير', 'chart'], ['COM-01', 'العمولات والرواتب', 'pct'], ['MSG-01', 'سجل الرسائل', 'msg']]],
        ['الإعدادات', [['SET-01', 'المستخدمون', 'people'], ['SET-03', 'الفروع', 'home'], ['SET-04', 'القوائم المرجعية', 'list'], ['SET-05', 'قوالب الرسائل', 'msg'], ['SET-06', 'العقد وشروطه', 'doc'], ['SET-07', 'الإعدادات العامة', 'gear'], ['SET-08', 'استيراد البيانات', 'dl'], ['SET-12', 'محتوى الموقع', 'image'], ['SET-09', 'سلة المحذوفات', 'trash'], ['SET-10', 'سجل التدقيق', 'clock']]],
    ];

    private const MENU_EM = [
        [null, [['DSH-02', 'يومي', 'sun'], ['BKG-01', 'الحجوزات', 'list'], ['BKG-02', 'حجز جديد', 'plus'], ['CAL-01', 'التقويم', 'cal']]],
        ['المزيد', [['CUS-01', 'العملاء', 'people'], ['FRL-01', 'الفري لانسرز', 'drum'], ['ORG-02', 'إصدار التنظيمات', 'doc'], ['FIN-01', 'الإيرادات', 'money'], ['FIN-02', 'المدفوعات', 'money'], ['FIN-04', 'الصندوق اليومي', 'box'], ['INV-01', 'الأغراض', 'box'], ['INV-03', 'المنتجات', 'gift'], ['INV-05', 'المخزون الخارجي', 'truck'], ['INV-06', 'مهام المستودع', 'ware'], ['SUP-01', 'الموردون', 'truck'], ['SUP-04', 'المشتريات', 'ship'], ['CAT-01', 'الخدمات', 'tag'], ['CAT-03', 'الكوشات', 'star'], ['CAT-05', 'الباقات', 'gift'], ['REV-01', 'التقييمات', 'star'], ['RPT-01', 'التقارير', 'chart'], ['COM-01', 'عمولتي', 'pct'], ['MSG-01', 'سجل الرسائل', 'msg'], ['AUTH-04', 'حسابي', 'user']]],
    ];

    private const MENU_WH = [
        [null, [['WH-01', 'مهامي', 'check'], ['WH-04', 'الشحنات', 'ship'], ['WH-06', 'أغراض المستودع', 'ware'], ['CAL-01', 'التقويم', 'cal'], ['AUTH-04', 'حسابي', 'user']]],
    ];

    /** Screens every signed-in role opens from the header; the search is not for WH (CMP-01, BR-004). */
    private const HEADER = ['AUTH-04' => ['sa', 'admin', 'employee', 'warehouse'], 'NTF-01' => ['sa', 'admin', 'employee', 'warehouse'], 'GEN-01' => ['sa', 'admin', 'employee']];

    public static function key(Role $role): string
    {
        return match ($role) {
            Role::SA => 'SA', Role::AD => 'AD', Role::EM => 'EM', Role::WH => 'WH',
        };
    }

    public static function routeName(string $id): string
    {
        return strtolower(str_replace('-', '', $id));
    }

    public static function title(string $id): string
    {
        return self::SCREENS[$id][0];
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function bar(Role $role): array
    {
        return self::BAR[$role === Role::SA ? 'AD' : self::key($role)];
    }

    /** @return list<array{0: ?string, 1: list<array{0: string, 1: string, 2: string}>}> */
    public static function menu(Role $role): array
    {
        return match ($role) {
            Role::AD => self::MENU_AD,
            Role::EM => self::MENU_EM,
            Role::WH => self::MENU_WH,
            Role::SA => self::menuSa(),
        };
    }

    /** AD's menu, plus «المستودع» before «الموردون والمشتريات» and «الإعدادات التقنية» (prototype WF-101 fix). */
    private static function menuSa(): array
    {
        $menu = [];
        foreach (self::MENU_AD as $group) {
            if ($group[0] === 'الموردون والمشتريات') {
                $menu[] = ['المستودع', [['WH-01', 'مهامي', 'check'], ['WH-04', 'الشحنات الواردة', 'ship']]];
            }
            if ($group[0] === 'الإعدادات') {
                $group[1][] = ['SET-11', 'الإعدادات التقنية', 'gear'];
            }
            $menu[] = $group;
        }

        return $menu;
    }

    /** The screens a role reaches from its bar and menu: the top-level screens, which show the logo, not «→». */
    public static function roots(Role $role): array
    {
        $ids = array_column(self::bar($role), 0);
        foreach (self::menu($role) as [, $items]) {
            array_push($ids, ...array_column($items, 0));
        }

        return array_values(array_unique(array_diff($ids, ['MORE'])));
    }

    /** The role values that may open a screen (for the role middleware). */
    public static function rolesFor(string $id): array
    {
        if (isset(self::HEADER[$id])) {
            return self::HEADER[$id];
        }

        return array_values(array_map(
            fn (Role $r) => $r->value,
            array_filter(Role::cases(), fn (Role $r) => in_array($id, self::roots($r), true)),
        ));
    }

    /** «المزيد» on a phone: the menu without what the bar already shows. */
    public static function more(Role $role): array
    {
        $inBar = array_column(self::bar($role), 0);
        $out = [];
        foreach (self::menu($role) as [$title, $items]) {
            $items = array_values(array_filter($items, fn ($i) => ! in_array($i[0], $inBar, true) && $i[0] !== 'AUTH-04'));
            if ($items) {
                $out[] = [$title === 'المزيد' ? null : $title, $items];
            }
        }

        return $out;
    }

    public static function canSearch(User $user): bool
    {
        return $user->role !== Role::WH;
    }
}
