<?php

/*
 * The fixed texts of the public website (WEB-01 to WEB-08 · US-071, WEB-10 · US-075), in Arabic: FSD 6.16 and the prototype. The English
 * ones are in lang/en/website.php with the same keys. Read through App\Support\WebsitePage::t(), in the page's language.
 * Texts the manager writes (SET-12) and the catalogue's names are not here.
 */
return [
    // the menu, also the title of each page
    'pages' => [
        'WEB-01' => 'الرئيسية',
        'WEB-02' => 'الخدمات',
        'WEB-03' => 'الباقات',
        'WEB-04' => 'الكوشات والديكور',
        'WEB-05' => 'المنتجات',
        'WEB-07' => 'المعرض',
        'WEB-08' => 'الفروع وتواصل معنا',
        'WEB-10' => 'الصفحة غير موجودة',   // not in the menu: the title in the browser
        'WEB-09' => 'التقييم',             // not in the menu either (US-069)
    ],
    // WEB-09 · the review page (US-069): labels; the messages are in lang/ar/messages.php
    'review' => [
        'heading' => 'كيف كانت مناسبتك؟',
        'stars' => 'التقييم',
        'comment' => 'ملاحظاتك',
        'details' => 'بياناتك',
        'name' => 'الاسم',
        'phone' => 'رقم الهاتف',
        'event_type' => 'نوع المناسبة',
        'event_none' => 'اختر نوع المناسبة',
        'submit' => 'إرسال التقييم',
        'visit' => 'زوروا موقعنا',
    ],
    'menu' => 'القائمة',
    'other_language' => 'English',

    // WhatsApp (BR-172): the button and the ready message of every page that is not an item's
    'order' => 'اطلب عبر واتساب',
    'ask_general' => 'مرحباً، أود الاستفسار عن خدماتكم.',
    'ask_item' => 'مرحباً، أود الاستفسار عن: :item — :link',   // an item's page (US-072)

    // the cards: price by «طريقة عرض السعر» (BR-171, A-73)
    'currency' => 'د.أ',
    'from' => 'ابتداءً من :price',
    'ask_price' => 'اسألنا عن السعر',
    'includes' => 'تشمل :count عناصر',
    'ready_in' => 'يُجهَّز خلال :days أيام',
    'details' => 'عرض التفاصيل والصور',

    // WEB-01
    'photo' => 'صورة :number',
    'previous' => 'السابق',
    'next' => 'التالي',
    'featured' => 'عناصر مميزة',
    'view_all' => 'عرض الكل',
    'full_gallery' => 'المعرض الكامل',
    'about' => 'من نحن',
    'our_branches' => 'فروعنا',

    // WEB-02 to WEB-05, and WEB-07
    'more' => 'عرض المزيد',

    // WEB-07 (US-073): the first tab; the others are the categories of SET-12
    'all' => 'الكل',

    // WEB-06 (US-072)
    'crumbs' => 'مسار التنقل',
    'enlarge' => 'تكبير',
    'close' => 'إغلاق',
    'copy' => 'نسخ الرابط',
    'contents' => 'تشمل',
    'options' => 'خيارات متاحة',
    'lead_time' => 'مدة التجهيز :days أيام',
    'branch' => 'الفرع',
    'similar' => 'عناصر مشابهة',

    // WEB-10
    'not_found' => 'الصفحة غير موجودة.',
    'back_home' => 'العودة إلى الرئيسية',
    'contact' => 'تواصل عبر واتساب',

    // a branch, and the foot of every page
    'call' => 'اتصال',
    'whatsapp' => 'واتساب',
    'map' => 'الموقع على الخريطة',
    'branches_in_irbid' => 'فروعنا في إربد',
    'instagram' => 'إنستغرام',
    'facebook' => 'فيسبوك',
    'tiktok' => 'تيك توك',

    // «معاينة الموقع» (SET-12)
    'preview' => 'معاينة غير منشورة',
    'back_to_content' => 'العودة إلى محتوى الموقع',

    'retry' => 'إعادة المحاولة',   // E-900

    // the landing front of WEB-01 («صفحة الهبوط», 30-12-2026): its fixed texts, as Zeina's landing page words them (to a woman).
    // The headings and sentences the manager can change are in SET-12 «صفحة الهبوط».
    'landing' => [
        'nav' => ['home' => 'الرئيسية', 'services' => 'الخدمات', 'packages' => 'الباقات', 'works' => 'أفكار الديكور', 'studio' => 'استوديو الحناء', 'contact' => 'الفروع والتواصل'],
        'more' => 'المزيد',   // in the menu's row: opens the website's other pages (01-01-2027)
        'see_ideas' => 'شاهدي أفكار الديكور',
        'book' => 'احجزي استشارتك',
        'try_studio' => 'جرّبي استوديو الحناء التفاعلي',
        'film' => 'فيديو :brand',
        'enlarge_photo' => 'تكبير صورة :name',
        'photo_of' => 'صورة :number من :name',
        'open_studio' => 'افتحي استوديو الحناء',
        'studio' => 'استوديو الحناء',
        'tone' => 'لون الديكور',
        'tone_as_is' => 'كما في الصور',
        'tones' => ['عنابي', 'أخضر', 'وردي', 'ذهبي', 'أبيض', 'أزرق ملكي'],   // in the order of WebsiteLanding::TONES
        'package_details' => 'تفاصيل :name',
        'choose_package' => 'اختاري الباقة',
        'enlarge_package' => 'تكبير صورة الباقة',
        'what_included' => 'ماذا تشمل الباقة؟',
        'ask_package' => 'استفسري عن هذه الباقة',
        'chosen_package' => 'الباقة المختارة',
        'branch' => 'الفرع المفضل',
        'date' => 'تاريخ المناسبة',
        'guests' => 'عدد الضيوف (تقريبي)',
        'notes' => 'ملاحظات إضافية',
        'extras' => 'استفسري عن إضافات',
        'extras_note' => 'تُحدّد تكلفة الإضافات عند التواصل.',
        'review' => 'راجعي الصور والتفاصيل',
        'send' => 'أرسلي الطلب عبر واتساب',
        'prepare' => 'تجهيز الطلب للنسخ',
        'copy_request' => 'نسخ الطلب',
        'request_text' => 'نص الطلب',
        // read by js/dania-landing.js, which puts the values in place of :name
        'js' => [
            'zoom' => 'تكبير',
            'unzoom' => 'تصغير',
            'count' => ':n من :total',
            'photo_of' => 'صورة :number من :name',
            'tone_note' => 'لون الديكور · :tone',
            'tone_as_is' => 'كما في الصور',
            'package_price' => 'سعر الباقة: :price',
            'ask_price' => 'اسألنا عن السعر',
            'status_wa' => 'يفتح واتساب برسالة جاهزة، ولا يُرسل شيء قبل أن تضغطي «إرسال» هناك.',
            'status_copy' => 'رقم واتساب غير متوفر حالياً. بعد تجهيز الطلب، انسخيه وأرسليه عبر حساباتنا.',
            'status_opened' => 'فتحنا واتساب برسالتكِ. إن لم يُفتح، انسخي الطلب وأرسليه.',
            'status_ready' => 'الطلب جاهز للنسخ. لم يُرسل بعد.',
            'status_copied' => 'تم النسخ.',
            'status_select' => 'انسخي النص المحدد يدوياً.',
            'list' => '، ',
            'msg_title' => 'طلب استفسار — :brand',
            'msg_occasion' => 'المناسبة: :occasion',
            'msg_package' => 'الباقة: :name',
            'msg_price' => 'السعر المعروض: :price',
            'msg_tone' => 'لون الديكور: :tone',
            'msg_branch' => 'الفرع: :branch',
            'msg_date' => 'التاريخ: :date',
            'msg_guests' => 'عدد الضيوف: :count',
            'msg_extras' => 'أرغب بمعرفة سعر الإضافات التالية: :list',
            'msg_notes' => 'ملاحظات: :notes',
        ],
    ],
];
