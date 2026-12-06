<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Database\Seeder;

class OfferSeeder extends Seeder
{
    public function run(): void
    {
        $offers = [
            [
                'name' => 'Happy Hour Coffee',
                'description' => '25% off every hot coffee drink between 6 and 9 in the evening',
                'discount_type' => 'percentage',
                'discount_value' => 25,
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'start_time' => '18:00',
                'end_time' => '21:00',
                'days' => null,
                'is_active' => true,
                'display_on_menu' => true,
                'items' => ['Espresso', 'Cappuccino', 'Latte', 'Flat White', 'Spanish Latte'],
            ],
            [
                'name' => 'Weekend Grill',
                'description' => '50 EGP off the mixed grill and kofta every Friday and Saturday',
                'discount_type' => 'fixed',
                'discount_value' => 50,
                'start_date' => now()->subDays(7)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'start_time' => null,
                'end_time' => null,
                'days' => [5, 6],
                'is_active' => true,
                'display_on_menu' => true,
                'items' => ['Mixed Grill Platter', 'Kofta Skewers'],
            ],
            [
                'name' => 'Dessert Week',
                'description' => '15% off all desserts this month',
                'discount_type' => 'percentage',
                'discount_value' => 15,
                'start_date' => now()->subDays(3)->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
                'start_time' => null,
                'end_time' => null,
                'days' => null,
                'is_active' => true,
                'display_on_menu' => true,
                'items' => ['Classic Cheesecake', 'Chocolate Cake', 'Vanilla Ice Cream', 'Pistachio Ice Cream'],
            ],
            [
                'name' => 'Summer Cooler',
                'description' => '10% off fresh juices - switched off for the season',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'start_date' => now()->subDays(40)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
                'start_time' => null,
                'end_time' => null,
                'days' => null,
                'is_active' => false,
                'display_on_menu' => false,
                'items' => ['Fresh Orange Juice', 'Mango Juice', 'Strawberry Juice'],
            ],
        ];

        foreach ($offers as $data) {
            $itemNames = $data['items'];
            unset($data['items']);

            /** @var Offer $offer */
            $offer = Offer::updateOrCreate(['name' => $data['name']], $data);

            $offer->menuItems()->sync(
                MenuItem::whereIn('name', $itemNames)->pluck('id')->all()
            );
        }
    }
}
