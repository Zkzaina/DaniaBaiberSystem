<?php

/*
 * How audit lines read in the «السجل» tab (CMP-15) and later in SET-10.
 * Actions are stored as a short key (App\Support\Audit) and shown with these names, as in the prototype.
 * A later story that logs a new action adds its name here.
 */

return [
    'actions' => [
        'create' => 'إنشاء',
        'update' => 'تعديل',
        'delete' => 'حذف',
        'restore' => 'استعادة',
        'export' => 'تصدير',
        'login' => 'دخول',
        'logout' => 'خروج',
        'print' => 'طباعة',
        'download' => 'تنزيل',
        'import' => 'استيراد',
        'resend_login' => 'إعادة إرسال بيانات الدخول',
        'resend' => 'إعادة إرسال',   // US-060: a failed message sent again on its row
        'activate' => 'تفعيل',
        'disable' => 'تعطيل',
        'handover' => 'نقل المتابعة',
        'password' => 'تغيير كلمة المرور',
        'otp_request' => 'طلب رمز تحقق',
        'otp_ok' => 'تحقق برمز صحيح',
        'otp_failed' => 'رمز تحقق خاطئ',
        'avatar' => 'تغيير الصورة',
        'logout_all' => 'الخروج من كل الأجهزة',
        'reorder' => 'ترتيب',
        'add_role' => 'إضافة دور جديد',   // US-021: a role typed in FRL-02
        'payment' => 'إنشاء دفعة',   // US-035: BKG-10 on the booking
        'confirm_assignment' => 'تأشير مؤكد',   // US-022: «تأشير كمؤكد» on the freelancer, with the booking's number
        'product_status' => 'حالة المنتج',
        'line_status' => 'تغيير حالة بند',   // US-028: a supplier item, on the booking (INV-05, BKG-07 #25)
        'confirm_supplier' => 'تأكيد مورد',   // US-028: INV-05 #5, BKG-07 #26
        'transfer_follow' => 'نقل متابعة',
        'security_record' => 'إنشاء تأمين',
        'security_edit' => 'تعديل التأمين',
        'org_edit' => 'تعديل التنظيمات',   // US-050: ORG-01 saved (lines added, changed or removed)
        'security_refund' => 'رد التأمين',
        'fine_create' => 'إنشاء غرامة',
        'fine_cancel' => 'إلغاء غرامة',
        'copy' => 'إنشاء حجز بالنسخ',
        'stock_movement' => 'حركة مخزون',
        'adjust_qty' => 'تعديل كمية',   // US-026: «الكمية الكلية» changed in INV-02 (A-69)
        'cancel' => 'إلغاء',   // US-033: «إلغاء الأمر» in SUP-04
        'confirm' => 'تأكيد',   // US-065: FIN-01 «تأكيد» of a revenue entry
        'close' => 'تسكير',   // US-068: FIN-04 «تسكير اليوم»
        'reopen' => 'إعادة فتح',   // US-068: FIN-04 «إعادة فتح اليوم»
        'print_receipt' => 'طباعة إيصال',   // US-053: DOC-02 on the booking
        'download_receipt' => 'تنزيل إيصال',   // US-053
        'print_contract' => 'طباعة العقد',   // US-052: DOC-01 on the booking
        'print_report' => 'طباعة تقرير الفترة',   // US-079: RPT-04 «طباعة»
        'download_report' => 'تنزيل تقرير الفترة',   // US-079: RPT-04 «تنزيل PDF»
        'print_organisation' => 'طباعة تقرير',   // US-051: ORG-02 «طباعة»
        'download_organisation' => 'تصدير تقرير',   // US-051: ORG-02 «حفظ PDF», «حفظ صورة», «مشاركة»
        'print_day_report' => 'طباعة تقرير التنظيم اليومي',   // US-077: RPT-02 «طباعة» (label for approval)
        'download_day_report' => 'تنزيل تقرير التنظيم اليومي',   // US-077: RPT-02 «تنزيل PDF» (label for approval)
        'print_period_report' => 'طباعة تقرير التنظيم لفترة',   // US-078: RPT-03 «طباعة» (label for approval)
        'download_period_report' => 'تنزيل تقرير التنظيم لفترة',   // US-078: RPT-03 «تنزيل PDF» (label for approval)
        'print_cashbox' => 'طباعة ملخص الصندوق',   // US-068: FIN-04 «طباعة الملخص»
        'download_cashbox' => 'تنزيل ملخص الصندوق',   // US-068
        'download_contract' => 'تنزيل العقد',   // US-052
        'photo_add' => 'رفع صورة',   // US-056: a photo of a warehouse task, on the booking with the task's number
        'photo_delete' => 'حذف صورة',   // US-056
        'confirm_prep' => 'تأكيد جاهزية',   // US-056: WH-02 «تأكيد الجاهزية»
        'confirm_receipt' => 'تأكيد استلام',   // US-059: WH-05 «تأكيد الاستلام»
        'confirm_return' => 'تأكيد إرجاع',   // US-057: WH-03 «تأكيد الإرجاع»
        // logged since their stories but never named here (system check, 28-12-2026)
        'complete' => 'إنهاء حجز',   // US-042, as the prototype
        'login_failed' => 'محاولة دخول فاشلة',   // US-001 (label for approval, like the ones below)
        'locked_out' => 'إيقاف الدخول مؤقتاً',   // US-001
        'test_send' => 'إرسال تجربة',   // US-012
        'backup' => 'نسخ احتياطي',   // US-013
        'print_salary' => 'طباعة كشف الراتب',   // US-082
        'download_salary' => 'تنزيل كشف الراتب',   // US-082
        'print_summary' => 'طباعة الملخص',   // US-080
        'download_summary' => 'تنزيل الملخص',   // US-080
    ],

    // Who did it, when it was not a staff member's own action (FSD §4.1, SET-10).
    'actors' => [
        'sa' => 'دعم بياناتي',
        'system' => 'النظام',
        'customer' => 'العميل عبر الرابط',   // US-017; written by the public review page (US-071)
    ],
];
