<?php

namespace App\Support;

/**
 * The starting content of SET-12 (US-018): the prototype's temporary texts until the team approves its own
 * (team decisions 12 and 15). Contact links start empty; featured items start empty. Hero, about and gallery
 * photos come with the second PR of US-018.
 */
final class WebsiteDefaults
{
    /** The public pages that have a «محركات البحث» title and description, as the prototype. */
    public const SEO_PAGES = [
        'WEB-01' => ['الرئيسية', 'Home'],
        'WEB-02' => ['الخدمات', 'Services'],
        'WEB-03' => ['الباقات', 'Packages'],
        'WEB-04' => ['الكوشات والديكور', 'Kosha and decor'],
        'WEB-05' => ['المنتجات', 'Products'],
        'WEB-07' => ['المعرض', 'Gallery'],
        'WEB-08' => ['الفروع وتواصل معنا', 'Branches and contact'],
    ];

    public static function sections(?int $branchId = null): array
    {
        $seo = [];
        foreach (self::SEO_PAGES as $page => [$ar, $en]) {
            $seo[$page] = ['title' => ['ar' => 'دانيا بيبرس | '.$ar, 'en' => 'Dania Baibars | '.$en], 'desc' => ['ar' => '', 'en' => '']];
        }

        return [
            'home' => [
                'title' => ['ar' => 'كُلّ مُناسبة تستحقّ حِكاية', 'en' => 'Every occasion deserves a story'],
                'sub' => ['ar' => 'تصميم وتنظيم حفلات الحنة والمناسبات الخاصة بلمسة تراثية عصرية وأجواء استثنائية.', 'en' => 'Henna nights and special occasions, designed and organised with a modern heritage touch.'],
                'cta' => ['ar' => 'اطلب عبر واتساب', 'en' => 'Order on WhatsApp'],
                'featured' => [],
            ],
            'about' => [
                'text' => ['ar' => 'دانيا بيبرس لتنظيم حفلات الحنة والمناسبات في إربد. نصمّم كل مناسبة بلمسة تراثية عصرية، من الكوشة والتوزيعات إلى الفرقة والتصوير، في فرعين: فرع السوق وفرع المول.', 'en' => 'Dania Baibars plans henna nights and occasions in Irbid. We design every event with a modern heritage touch, from the kosha and favours to the band and photography, in two branches: Souq and Mall.'],
            ],
            'gallery' => [],   // the photos are media rows of this section; category and caption in gallery_images
            'contact' => ['instagram' => '', 'facebook' => '', 'tiktok' => '', 'wa_branch_id' => $branchId],
            'seo' => $seo,
        ];
    }
}
