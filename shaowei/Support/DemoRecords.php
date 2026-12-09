<?php
// Module owner: Ng Shao Wei. Entirely synthetic, relative-date demonstration records.
namespace App\Support;

class DemoRecords
{
    public static function found(): array
    {
        $examples = [
            [
                'demo-umbrella',
                'Navy folding umbrella',
                'Accessories',
                'Blue',
                'Library',
                2,
                'A compact navy umbrella with a wooden handle. Found beside the reading desks.',
                'demo-ng',
                'available',
            ],
            [
                'demo-headphones',
                'Wireless over-ear headphones',
                'Electronics',
                'Black',
                'Lecture Hall',
                5,
                'Black wireless headphones inside a soft carrying case.',
                'demo-ng',
                'available',
            ],
            [
                'demo-bottle',
                'Stainless steel water bottle',
                'Accessories',
                'Green',
                'Sports Complex',
                34,
                'A green insulated bottle with a small mountain sticker.',
                'demo-other',
                'available',
            ],
            [
                'demo-keys',
                'Keys with a red fabric tag',
                'Keys',
                'Red',
                'Cafeteria',
                31,
                'Three keys on a silver ring with a plain red fabric tag.',
                'demo-ng',
                'available',
            ],
            [
                'demo-tote',
                'Canvas tote bag',
                'Bags',
                'White',
                'Student Centre',
                1,
                'White canvas tote containing a notebook and a pencil case.',
                'demo-other',
                'available',
            ],
            [
                'demo-calculator',
                'Scientific calculator',
                'Electronics',
                'Black',
                'Library',
                12,
                'A black scientific calculator with its slide cover.',
                'demo-ng',
                'claimed',
            ],
            [
                'demo-book',
                'Introduction to computing textbook',
                'Books',
                'Blue',
                'Lecture Hall',
                48,
                'Blue paperback textbook with no identifying name.',
                'demo-ng',
                'archived',
            ],
            [
                'demo-wallet',
                'Brown zip wallet',
                'Wallets',
                'Brown',
                'Car Park',
                3,
                'Small brown zip wallet. Identifying contents are held privately by the service desk.',
                'demo-other',
                'available',
            ],
        ];
        $items = [];
        foreach ($examples as $entry) {
            [
                $id,
                $name,
                $category,
                $colour,
                $location,
                $days,
                $description,
                $owner,
                $status,
            ] = $entry;
            $found = now()->subDays($days)->toDateString();
            $items[$id] = [
                'id' => $id,
                'name' => $name,
                'category' => $category,
                'colour' => $colour,
                'location' => $location,
                'location_detail' => 'Near the main entrance',
                'description' => $description,
                'found_date' => $found,
                'storage_location' => 'Service desk · Cabinet A',
                'retain_until' => \Carbon\CarbonImmutable::parse($found)
                    ->addDays(config('found.retention_days'))
                    ->toDateString(),
                'owner_id' => $owner,
                'status' => $status,
                'photos' => [],
                'version' => 1,
                'created_at' => $found . 'T09:00:00+08:00',
                'updated_at' => $found . 'T09:00:00+08:00',
                'archived_at' =>
                    $status === 'archived'
                        ? now()->subDays(8)->toIso8601String()
                        : null,
                'archive_reason' =>
                    $status === 'archived'
                        ? 'Demonstration archive after retention review.'
                        : null,
                'history' => [
                    [
                        'action' => 'Synthetic record prepared',
                        'by' => 'Demo setup',
                        'at' => $found . 'T09:00:00+08:00',
                    ],
                ],
            ];
        }
        return $items;
    }

    public static function lost(): array
    {
        return [
            [
                'id' => 'LOST-DEMO-101',
                'name' => 'Lost navy umbrella',
                'category' => 'Accessories',
                'colour' => 'Blue',
                'location' => 'Library',
                'lost_date' => now()->subDays(3)->toDateString(),
                'description' =>
                    'Folding navy umbrella, wooden handle.',
            ],
            [
                'id' => 'LOST-DEMO-102',
                'name' => 'Missing headphones',
                'category' => 'Electronics',
                'colour' => 'Black',
                'location' => 'Lecture Hall',
                'lost_date' => now()->subDays(6)->toDateString(),
                'description' =>
                    'Wireless over-ear headphones with a carrying case.',
            ],
            [
                'id' => 'LOST-DEMO-103',
                'name' => 'House keys',
                'category' => 'Keys',
                'colour' => 'Red',
                'location' => 'Cafeteria',
                'lost_date' => now()->subDays(33)->toDateString(),
                'description' => 'Three keys and a red fabric tag.',
            ],
            [
                'id' => 'LOST-DEMO-104',
                'name' => 'Green bottle',
                'category' => 'Accessories',
                'colour' => 'Green',
                'location' => 'Sports Complex',
                'lost_date' => now()->subDays(35)->toDateString(),
                'description' =>
                    'Steel water bottle with mountain sticker.',
            ],
        ];
    }
}
