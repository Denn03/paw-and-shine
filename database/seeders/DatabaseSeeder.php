<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['Basic Bath', 'A gentle wash, blow-dry and brush-out for a coat that feels fresh and soft.', '22000.00', 30],
            ['Full Grooming', 'A bath, blow-dry and tailored haircut with nail trimming and ear care.', '48000.00', 75],
            ['Nail Clipping', 'Careful trimming to help keep paws comfortable on everyday walks.', '8000.00', 15],
            ['Hair Trimming', 'A tidy-up around the face, feet and coat to keep your pet comfortable.', '26000.00', 45],
            ['Ear Cleaning', 'Gentle cleaning around the outer ear for routine grooming care.', '7000.00', 15],
            ['Teeth Cleaning', 'A gentle brushing session for everyday oral care.', '10000.00', 15],
            ['Spa Treatment', 'A soothing bath with a conditioning treatment and a gentle coat brush.', '38000.00', 60],
        ];

        foreach ($catalog as [$name, $description, $price, $duration]) {
            Service::firstOrCreate(['name' => $name], [
                'description' => $description,
                'price' => $price,
                'duration_minutes' => $duration,
                'active' => true,
            ]);
        }
    }
}
