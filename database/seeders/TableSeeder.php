<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            ['T01', 'public', 1, 2, 'Ground Floor'],
            ['T02', 'public', 1, 2, 'Ground Floor'],
            ['T03', 'public', 2, 4, 'Ground Floor'],
            ['T04', 'public', 2, 4, 'Ground Floor'],
            ['T05', 'public', 2, 4, 'First Floor'],
            ['T06', 'public', 4, 6, 'First Floor'],
            ['T07', 'public', 4, 6, 'Garden'],
            ['T08', 'public', 6, 8, 'Garden'],
            ['VIP-1', 'private', 4, 8, 'Private Room'],
            ['VIP-2', 'private', 6, 10, 'Private Room'],
            ['G01', 'public', 2, 6, 'Garden'],
            ['T09', 'public', 2, 4, 'First Floor'],
        ];

        foreach ($tables as $index => $row) {
            $table = RestaurantTable::updateOrCreate(
                ['table_number' => $row[0]],
                [
                    'type' => $row[1],
                    'min_members' => $row[2],
                    'max_members' => $row[3],
                    'location' => $row[4],
                    'status' => $row[0] === 'T09' ? 'maintenance' : 'available',
                ]
            );

            $table->ensureQrToken();
        }
    }
}
