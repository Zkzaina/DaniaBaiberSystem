<?php

/*
 * Status badge labels (FSD §6.0 CMP-13). Each group maps a status key to the text the badge shows.
 * The badge colour comes from the CSS class st-{key} or tg-{key} (public/css/dania.css).
 */

return [
    'booking' => [
        'draft' => 'مسودة',
        'confirmed' => 'مؤكد',
        'postponed' => 'مؤجل',
        'delivered' => 'مُسلَّم',
        'returned' => 'مُرجَع',
        'completed' => 'منتهٍ',
        'cancelled' => 'ملغى',
    ],
    'revenue' => [
        'pending' => 'بانتظار التأكيد',
        'confirmed' => 'مؤكد',
        'cancelled' => 'ملغى',
    ],
    'payable' => [
        'due' => 'مستحق',
        'paid' => 'مدفوع',
        'cancelled' => 'ملغى',
    ],
    'tag' => [
        'nofl' => 'بدون فري لانسر',
        'edit' => 'معدّلة',
        'unconf' => 'غير مؤكد',
        'mustchange' => 'يجب تغيير كلمة المرور',
        'late' => 'متأخرة',   // US-054
    ],
    'user' => [
        'active' => 'نشط',
        'inactive' => 'معطّل',
    ],
];
