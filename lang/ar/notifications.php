<?php

/*
 * WhatsApp and in-app notification texts, keyed by their FSD v1.5 §8 code and copied word for word.
 * Values between {} are replaced when the message is sent. SET-05 (US-061) makes them editable later.
 */

return [
    // In-app (NTF-01, US-006). More codes are added by the stories that send them.
    'N-14' => 'جاهزية تجهيز الحجز {رقم_الحجز} ليوم {التاريخ} — {عدد_الصور} صور.',
    'N-23' => 'أصبحتِ مسؤولة عن متابعة {العدد} حجوزات{ منها رقم_الحجز}.',
    'N-17' => 'مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).',
    'N-32' => 'فشل النسخ الاحتياطي اليومي: {السبب}.',   // US-013

    // WhatsApp
    'N-31' => 'رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.',
    'N-30' => 'أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.',
];