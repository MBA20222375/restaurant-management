<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Section;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            [
                'name' => 'Main Menu', 'name_ar' => 'المنيو الرئيسي', 'description' => 'Starters, mains, grills and salads',
                'categories' => [
                    [
                        'name' => 'Starters', 'name_ar' => 'المقبلات',
                        'subcategories' => [
                            ['name' => 'Soups', 'name_ar' => 'الشوربة', 'items' => [
                                ['Lentil Soup', 'شوربة عدس', 45, 8, ['vegetarian'], 'Slow cooked lentils with cumin and lemon'],
                                ['Chicken Soup', 'شوربة فراخ', 55, 8, [], 'Clear chicken broth with vegetables and vermicelli'],
                            ]],
                            ['name' => 'Appetizers', 'name_ar' => 'المازات', 'items' => [
                                ['Spring Rolls', 'سبرينج رول', 60, 10, ['vegetarian'], 'Crispy vegetable rolls with sweet chilli dip'],
                                ['Cheese Sambousek', 'سمبوسك جبنة', 65, 10, ['vegetarian'], 'Fried pastry filled with white cheese'],
                                ['Hummus', 'حمص', 50, 5, ['vegan', 'vegetarian'], 'Chickpea dip with tahini, olive oil and pine nuts'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Main Dishes', 'name_ar' => 'الأطباق الرئيسية',
                        'subcategories' => [
                            ['name' => 'Chicken', 'name_ar' => 'فراخ', 'items' => [
                                ['Grilled Chicken Half', 'نصف فرخة مشوية', 180, 25, ['popular'], 'Half chicken grilled with herbs, served with rice'],
                                ['Chicken Shawarma Plate', 'طبق شاورما فراخ', 150, 15, ['popular'], 'Shawarma with garlic sauce, pickles and bread'],
                                ['Chicken Curry', 'كاري فراخ', 165, 20, ['spicy'], 'Chicken in a rich curry sauce with basmati rice'],
                            ]],
                            ['name' => 'Beef', 'name_ar' => 'لحوم', 'items' => [
                                ['Beef Steak', 'ستيك لحمة', 320, 25, ['chef_special'], 'Grilled sirloin with pepper sauce and potatoes'],
                                ['Beef Stroganoff', 'ستروجانوف لحمة', 210, 20, [], 'Beef strips in creamy mushroom sauce with rice'],
                            ]],
                            ['name' => 'Seafood', 'name_ar' => 'أسماك', 'items' => [
                                ['Grilled Sea Bass', 'قاروص مشوي', 340, 25, [], 'Whole sea bass grilled with lemon and herbs'],
                                ['Shrimp Scampi', 'جمبري سكامبي', 290, 20, ['spicy'], 'Shrimp sauteed with garlic, chilli and butter'],
                            ]],
                            ['name' => 'Vegetarian', 'name_ar' => 'نباتي', 'items' => [
                                ['Vegetable Tagine', 'طاجن خضار', 140, 20, ['vegan', 'vegetarian'], 'Seasonal vegetables slow cooked in tomato sauce'],
                                ['Pasta Alfredo', 'مكرونة ألفريدو', 160, 15, ['vegetarian'], 'Fettuccine in creamy parmesan sauce'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Grills', 'name_ar' => 'المشويات',
                        'subcategories' => [
                            ['name' => 'Mixed Grill', 'name_ar' => 'مشكل مشويات', 'items' => [
                                ['Mixed Grill Platter', 'طبق مشويات مشكل', 450, 30, ['chef_special', 'popular'], 'Kofta, shish tawook and lamb chops with grilled vegetables'],
                            ]],
                            ['name' => 'Kofta', 'name_ar' => 'كفتة', 'items' => [
                                ['Kofta Skewers', 'أسياخ كفتة', 220, 20, ['spicy'], 'Three skewers of spiced minced beef with tahini'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Salads', 'name_ar' => 'السلطات',
                        'subcategories' => [
                            ['name' => 'Fresh Salads', 'name_ar' => 'سلطات طازجة', 'items' => [
                                ['Greek Salad', 'سلطة يوناني', 85, 7, ['vegetarian'], 'Cucumber, tomato, olives and feta cheese'],
                                ['Caesar Salad', 'سلطة سيزر', 95, 7, ['vegetarian'], 'Romaine, parmesan and caesar dressing'],
                                ['Tabbouleh', 'تبولة', 70, 7, ['vegan', 'vegetarian'], 'Parsley, bulgur, tomato and lemon'],
                            ]],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Drinks Menu', 'name_ar' => 'منيو المشروبات', 'description' => 'Hot drinks, cold drinks and fresh juices',
                'categories' => [
                    [
                        'name' => 'Hot Beverages', 'name_ar' => 'مشروبات ساخنة',
                        'subcategories' => [
                            ['name' => 'Coffee', 'name_ar' => 'قهوة', 'items' => [
                                ['Espresso', 'إسبريسو', 35, 4, [], 'Single shot of our house blend'],
                                ['Cappuccino', 'كابتشينو', 55, 5, ['popular'], 'Espresso with steamed milk and foam'],
                                ['Latte', 'لاتيه', 60, 5, [], 'Espresso with plenty of steamed milk'],
                            ]],
                            ['name' => 'Tea', 'name_ar' => 'شاي', 'items' => [
                                ['Mint Tea', 'شاي بالنعناع', 30, 4, ['vegetarian'], 'Black tea with fresh mint'],
                                ['English Breakfast', 'شاي إنجليزي', 35, 4, [], 'Classic breakfast tea served with milk'],
                            ]],
                            ['name' => 'Specialty Coffee', 'name_ar' => 'قهوة مختصة', 'items' => [
                                ['Flat White', 'فلات وايت', 65, 5, [], 'Double ristretto with velvety milk'],
                                ['Spanish Latte', 'سبانيش لاتيه', 70, 5, ['popular'], 'Espresso with condensed milk'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Cold Beverages', 'name_ar' => 'مشروبات باردة',
                        'subcategories' => [
                            ['name' => 'Soft Drinks', 'name_ar' => 'مشروبات غازية', 'items' => [
                                ['Cola', 'كولا', 30, 2, [], 'Chilled soft drink, 330 ml'],
                                ['Sparkling Water', 'مياه غازية', 25, 2, [], 'Chilled sparkling water, 500 ml'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Juices', 'name_ar' => 'العصائر',
                        'subcategories' => [
                            ['name' => 'Citrus', 'name_ar' => 'حمضيات', 'items' => [
                                ['Fresh Orange Juice', 'عصير برتقال فريش', 45, 5, ['vegan', 'vegetarian'], 'Freshly squeezed oranges'],
                                ['Lemon Mint', 'ليمون بالنعناع', 40, 5, ['vegan', 'vegetarian'], 'Lemon, mint and crushed ice'],
                            ]],
                            ['name' => 'Seasonal', 'name_ar' => 'موسمي', 'items' => [
                                ['Mango Juice', 'عصير مانجو', 55, 5, ['vegetarian'], 'Seasonal mango blended fresh'],
                                ['Strawberry Juice', 'عصير فراولة', 50, 5, ['vegetarian'], 'Fresh strawberries with a touch of sugar'],
                            ]],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Desserts Menu', 'name_ar' => 'منيو الحلويات', 'description' => 'Cakes and ice cream',
                'categories' => [
                    [
                        'name' => 'Cakes', 'name_ar' => 'كيك',
                        'subcategories' => [
                            ['name' => 'Cheesecake', 'name_ar' => 'تشيز كيك', 'items' => [
                                ['Classic Cheesecake', 'تشيز كيك كلاسيك', 75, 5, ['popular'], 'Baked cheesecake with berry coulis'],
                            ]],
                            ['name' => 'Chocolate', 'name_ar' => 'شوكولاتة', 'items' => [
                                ['Chocolate Cake', 'كيك شوكولاتة', 70, 5, ['vegetarian'], 'Molten chocolate cake with vanilla cream'],
                            ]],
                        ],
                    ],
                    [
                        'name' => 'Ice Cream', 'name_ar' => 'آيس كريم',
                        'subcategories' => [
                            ['name' => 'Scoops', 'name_ar' => 'سكوب', 'items' => [
                                ['Vanilla Ice Cream', 'آيس كريم فانيليا', 45, 3, ['vegetarian'], 'Two scoops of vanilla bean ice cream'],
                                ['Pistachio Ice Cream', 'آيس كريم بستاشيو', 55, 3, ['vegetarian'], 'Two scoops of pistachio ice cream'],
                            ]],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($menu as $sectionIndex => $sectionData) {
            $section = Section::updateOrCreate(
                ['name' => $sectionData['name']],
                [
                    'name_ar' => $sectionData['name_ar'],
                    'description' => $sectionData['description'],
                    'display_order' => $sectionIndex + 1,
                    'is_active' => true,
                ]
            );

            foreach ($sectionData['categories'] as $categoryIndex => $categoryData) {
                $category = Category::updateOrCreate(
                    ['section_id' => $section->id, 'name' => $categoryData['name']],
                    [
                        'name_ar' => $categoryData['name_ar'],
                        'display_order' => $categoryIndex + 1,
                        'is_active' => true,
                    ]
                );

                foreach ($categoryData['subcategories'] as $subIndex => $subData) {
                    $subcategory = Subcategory::updateOrCreate(
                        ['category_id' => $category->id, 'name' => $subData['name']],
                        [
                            'name_ar' => $subData['name_ar'],
                            'display_order' => $subIndex + 1,
                            'is_active' => true,
                        ]
                    );

                    foreach ($subData['items'] as $itemData) {
                        MenuItem::updateOrCreate(
                            ['subcategory_id' => $subcategory->id, 'name' => $itemData[0]],
                            [
                                'name_ar' => $itemData[1],
                                'price' => $itemData[2],
                                'prep_time_minutes' => $itemData[3],
                                'tags' => $itemData[4],
                                'description' => $itemData[5],
                                'availability' => 'available',
                            ]
                        );
                    }
                }
            }
        }

        // One item is out of stock so the availability switch is visible in the demo.
        MenuItem::where('name', 'Grilled Sea Bass')->update(['availability' => 'out_of_stock']);
    }
}
