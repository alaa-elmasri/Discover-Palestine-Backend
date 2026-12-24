<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Content;

class ClothingSeeder extends Seeder
{
    public function run(): void
    {
        $clothingItems = [
            [
                'title_ar' => 'الثوب الفلسطيني المطرز',
                'title_en' => 'Palestinian Embroidered Dress',
                'slug' => 'palestinian-embroidered-dress',
                'category' => 'أزياء تراثية',
                'region' => 'فلسطين',
                'short_description' => 'ثوب يحمل بين خيوطه حكاية الأرض والهوية، ويجسد جمال التطريز الفلسطيني الأصيل.',
                'description' => 'يُعد الثوب الفلسطيني المطرز من أبرز مظاهر التراث الشعبي والهوية الثقافية في فلسطين. فهو ليس مجرد قطعة من الملابس، بل حكاية فنية تنسجها الأيدي الفلسطينية غرزةً بعد غرزة. تتزين أثوابه بزخارف وتطريزات يدوية تتنوع في أشكالها وألوانها، وتعكس الذوق الفني والمهارة التي توارثتها النساء عبر الأجيال. وتحمل تفاصيل الثوب قيمة تراثية خاصة، إذ ترتبط الأزياء التقليدية بالمناسبات الاجتماعية والذاكرة الشعبية والانتماء إلى الأرض.',
                'image' => 'https://commons.wikimedia.org/wiki/Special:FilePath/A%20hand-embroidered%20Palestinian%20dress2.jpg?width=1000',
            ],
            [
                'title_ar' => 'ثوب رام الله',
                'title_en' => 'Ramallah Dress',
                'slug' => 'ramallah-dress',
                'category' => 'ثوب تقليدي',
                'region' => 'رام الله',
                'short_description' => 'أناقة تراثية من رام الله، تتميز بتفاصيلها المطرزة التي تعكس أصالة المنطقة.',
                'description' => 'يمثل ثوب رام الله جانبًا مميزًا من تاريخ الأزياء الفلسطينية التقليدية. ويعبر تصميمه وتطريزه عن الذوق الشعبي الذي تميزت به نساء المنطقة، حيث تتداخل الألوان والزخارف في تفاصيل تمنح الثوب طابعًا خاصًا. وتظهر قيمة هذا الزي في ارتباطه بالهوية المحلية والعادات الاجتماعية، كما يعكس مهارة التطريز اليدوي الذي حافظت عليه الأجيال بوصفه فنًا تراثيًا ينتقل من الأم إلى الابنة.',
                'image' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Ramallah%20Dress%20%28Palestinian%20Thobe%29.jpg?width=1000',
            ],
            [
                'title_ar' => 'ثوب بيت لحم',
                'title_en' => 'Bethlehem Dress',
                'slug' => 'bethlehem-dress',
                'category' => 'ثوب تقليدي',
                'region' => 'بيت لحم',
                'short_description' => 'ثوب تراثي من بيت لحم، يجمع بين جمال التصميم ودقة الزخارف الفلسطينية.',
                'description' => 'يُعرف ثوب بيت لحم بمكانته المميزة ضمن الأزياء الفلسطينية التقليدية، فهو يعبر عن الذوق الفني والحرفية التي اشتهرت بها المنطقة. وتمنحه تفاصيل التطريز والزخارف مظهرًا غنيًا يجمع بين الأناقة والأصالة، كما تكشف كل قطعة عن جانب من المهارة اليدوية والاهتمام بالتفاصيل. وقد ارتبط هذا الزي بالمناسبات الاجتماعية والتراث الشعبي، ليبقى شاهدًا على جمال الأزياء التي حافظت عليها النساء الفلسطينيات عبر الزمن.',
                'image' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Bethlehem%20Dress%20%28Palestinian%20Thobe%29-2.jpg?width=1000',
            ],
            [
                'title_ar' => 'الثوب المجدلاوي',
                'title_en' => 'Majdali Dress',
                'slug' => 'majdali-dress',
                'category' => 'ثوب تقليدي',
                'region' => 'المجدل',
                'short_description' => 'زي تراثي يرتبط بالمجدل، ويحفظ ملامح من تاريخ النسيج والأزياء الفلسطينية.',
                'description' => 'يحمل الثوب المجدلاوي اسم مدينة المجدل، ويرتبط بتاريخها العريق في صناعة النسيج والأزياء التقليدية. ويعكس هذا الزي جانبًا من الحياة الشعبية الفلسطينية، حيث تتجلى قيمة الملابس في خاماتها وتفاصيلها وطريقة صناعتها. كما يمثل جزءًا من الذاكرة التراثية للمدينة، ويذكّر بما امتلكته فلسطين من تنوع في الحرف والمهارات الفنية التي شكلت ملامح هويتها الثقافية.',
                'image' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Traditional%20Palestinian%20dress.jpg?width=1000',
            ],
            [
                'title_ar' => 'الكوفية الفلسطينية',
                'title_en' => 'Palestinian Keffiyeh',
                'slug' => 'palestinian-keffiyeh',
                'category' => 'لباس شعبي',
                'region' => 'فلسطين',
                'short_description' => 'رمز فلسطيني حاضر في الذاكرة والوجدان، بنقوشه المميزة ودلالاته الوطنية.',
                'description' => 'تُعد الكوفية الفلسطينية من أشهر رموز التراث والهوية الوطنية. تتميز بنقوشها المتوارثة التي جعلتها قطعة معروفة داخل فلسطين وخارجها، ولم تعد مجرد غطاء للرأس، بل أصبحت علامة ترتبط بالانتماء والذاكرة الشعبية. وقد رافقت الكوفية أجيالًا من الفلسطينيين، وحضرت في الحياة اليومية والمناسبات الوطنية، لتظل رمزًا يعبر عن الارتباط بالأرض والتمسك بالهوية الفلسطينية.',
                'image' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Palestinian%20keffiyeh.jpg?width=1000',
            ],
            [
                'title_ar' => 'العباءة الفلسطينية',
                'title_en' => 'Palestinian Cloak',
                'slug' => 'palestinian-cloak',
                'category' => 'ملابس تقليدية',
                'region' => 'فلسطين',
                'short_description' => 'عباءة تقليدية تعكس الوقار والأناقة، وتحمل ملامح من الملبس الشعبي الفلسطيني.',
                'description' => 'تُعد العباءة الفلسطينية من قطع الملابس التقليدية التي ارتبطت بالمظهر الاجتماعي والأناقة في المجتمع الفلسطيني. وتتميز بطابعها الواسع وانسيابية قماشها، وقد تختلف خاماتها وألوانها وتفاصيلها الزخرفية باختلاف الاستخدام والمنطقة. وكانت تُرتدى فوق الملابس الأخرى، لتجمع بين العملية والمظهر التراثي الأصيل. وتمثل العباءة جزءًا من تنوع الأزياء الفلسطينية التي تعكس العادات الاجتماعية والذوق الشعبي المتوارث.',
                'image' => '',
            ],
        ];

        foreach ($clothingItems as $item) {
            Content::updateOrCreate(
                [
                    'type' => 'clothing',
                    'slug' => $item['slug'],
                ],
                [
                    'title_ar' => $item['title_ar'],
                    'title_en' => $item['title_en'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'image' => $item['image'],
                    'city_id' => null,
                    'extra_data' => [
                        'category' => $item['category'],
                        'region' => $item['region'],
                        'featured' => true,
                    ],
                    'status' => 'published',
                ]
            );
        }
    }
}
