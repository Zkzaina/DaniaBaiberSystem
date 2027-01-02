<?php

namespace App\Support;

/**
 * The starting content of SET-12 (US-018): the prototype's temporary texts until the team approves its own
 * (team decisions 12 and 15). Contact links start empty; featured items start empty. Hero, about and gallery
 * photos come with the second PR of US-018.
 *
 * «صفحة الهبوط» (30-12-2026) starts switched off, with the texts of Zeina's landing page; «مشاهد الحكاية» and «أفكار الديكور»
 * start with the photos delivered in public/landing (STORY, IDEAS): an item with «file» is one of them, until the manager
 * first saves the list in SET-12 and they become photos of her own (WebsiteContent::starter()).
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

    /** The photos delivered for «مشاهد الحكاية»: file => [caption in Arabic, in English]. All are 720 × 1280. */
    private const STORY = [
        'story-1.jpg' => ['استقبال بطابع تراثي', 'A heritage welcome'],
        'story-2.jpg' => ['تفاصيل الضيافة', 'Hospitality details'],
        'story-3.jpg' => ['جمال الديكور', 'The beauty of the decor'],
        'story-4.jpg' => ['فن الحناء', 'The art of henna'],
    ];

    /** The photos delivered for «أفكار الديكور»: file => [name in Arabic, in English, width, height]. The first two stand large. */
    private const IDEAS = [
        'idea-1.webp' => ['ركن ليلة الحنّة', 'The henna night corner', 1536, 1024],
        'idea-2.webp' => ['مدخل بالسدو والورد', 'A sadu and roses entrance', 1024, 1536],
        'idea-3.webp' => ['صينية البخور', 'The incense tray', 1254, 1254],
        'idea-4.webp' => ['توزيعات من الفخّار', 'Pottery favours', 1254, 1254],
        'idea-5.webp' => ['سلّة القش', 'The straw basket', 1254, 1254],
        'idea-6.webp' => ['أكياس الحنّة', 'Henna pouches', 1254, 1254],
        'idea-7.webp' => ['مناديل الحنّة', 'Henna napkins', 1254, 1254],
        'idea-8.webp' => ['زهور ركن الحنّة', 'Flowers of the henna corner', 1254, 1254],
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
            'landing' => [
                'enabled' => false,   // off: WEB-01 keeps its classic front
                'show' => ['story' => true, 'services' => true, 'ideas' => true, 'studio' => true, 'packages' => true, 'booking' => true],
                'tones' => true,      // «لون الديكور» on the photos of the packages
                'film' => true,       // the film of the front; off: its frame and the line under it go, and the title stands alone
                'eyebrow' => ['ar' => 'تنظيم مناسباتك بلمسة تراثية أنيقة', 'en' => 'Your occasions, planned with an elegant heritage touch'],
                'film_caption' => ['ar' => 'دانيا بيبرس | لحظات من عالم المناسبات', 'en' => 'Dania Baibars | Moments from our occasions'],
                'story' => [
                    'eyebrow' => ['ar' => 'DANIA BAIBARS / THE ART OF HENNA', 'en' => 'DANIA BAIBARS / THE ART OF HENNA'],
                    'heading' => ['ar' => 'من تفاصيل صغيرة، تولد حكاية كبيرة.', 'en' => 'From small details, a great story is born.'],
                    'text' => ['ar' => 'رحلة بصرية بين أصالة التراث وجمال لحظات الحناء، من مشاهد حقيقية.', 'en' => 'A visual journey through authentic heritage and the beauty of henna moments, from real scenes.'],
                ],
                'services_heading' => ['ar' => 'خدماتنا', 'en' => 'Our services'],
                'tiles' => [
                    ['ar' => 'ليلة الحناء', 'en' => 'Henna night'],
                    ['ar' => 'الأعراس', 'en' => 'Weddings'],
                    ['ar' => 'الخطوبة', 'en' => 'Engagements'],
                    ['ar' => 'أعياد الميلاد', 'en' => 'Birthdays'],
                ],
                'ideas' => [
                    'heading' => ['ar' => 'أفكار الديكور', 'en' => 'Decor ideas'],
                    'lead' => ['ar' => 'من مدخل الحفل إلى صينية البخور، اضغطي على أي صورة لتكبيرها.', 'en' => 'From the entrance to the incense tray: tap any photo to enlarge it.'],
                    'note' => ['ar' => 'صور مولّدة بالذكاء الاصطناعي، مستوحاة من فيديو ليلة الحنّة.', 'en' => 'AI-generated images, inspired by the henna night video.'],
                    'strip' => ['ar' => 'تفاصيل الحنّة', 'en' => 'Henna details'],
                ],
                'studio' => [
                    'heading' => ['ar' => 'جرّبي نقشتكِ بنفسك', 'en' => 'Try your own henna design'],
                    'text' => ['ar' => 'لعبة تفاعلية من دانيا بيبرس: العبيها هنا، باللمس أو بالماوس.', 'en' => 'An interactive game by Dania Baibars: play it here, by touch or with the mouse.'],
                ],
                'packages' => [
                    'heading' => ['ar' => 'باقات ليلة الحنّة', 'en' => 'Henna night packages'],
                    'lead' => ['ar' => 'جرّبي لون الديكور، ثم اختاري الباقة لتشاهدي صورها وتفاصيلها.', 'en' => 'Try a decor colour, then choose a package to see its photos and details.'],
                    'note' => ['ar' => 'الألوان عند تجربة لون الديكور تقريبية.', 'en' => 'Colours in the decor colour trial are approximate.'],
                ],
                'booking_heading' => ['ar' => 'طلب استفسار / حجز', 'en' => 'Enquiry / booking request'],
                'contact_heading' => ['ar' => 'فروعنا في إربد', 'en' => 'Our branches in Irbid'],
            ],
            // the photos of these two are media rows of their section, in the order of «items»: each item is one photo's caption and size
            'story' => ['items' => array_map(
                fn (string $file, array $photo) => ['file' => $file, 'cap' => ['ar' => $photo[0], 'en' => $photo[1]], 'w' => 720, 'h' => 1280],
                array_keys(self::STORY), self::STORY,
            )],
            'ideas' => ['items' => array_map(
                fn (string $file, array $photo) => ['file' => $file, 'cap' => ['ar' => $photo[0], 'en' => $photo[1]], 'w' => $photo[2], 'h' => $photo[3]],
                array_keys(self::IDEAS), self::IDEAS,
            )],
            'contact' => ['instagram' => '', 'facebook' => '', 'tiktok' => '', 'wa_branch_id' => $branchId],
            'seo' => $seo,
        ];
    }
}
