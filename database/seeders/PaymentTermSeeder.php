<?php

namespace Database\Seeders;

use App\Models\PaymentTerm;
use Illuminate\Database\Seeder;

class PaymentTermSeeder extends Seeder
{
    public function run(): void
    {
        $terms = [
            [
                'code' => 'COD',
                'name' => 'Cash on Delivery',
                'days' => 0,
                'description' => 'Payment required immediately.',
                'is_active' => true,
            ],
            [
                'code' => 'NET07',
                'name' => '7 Days',
                'days' => 7,
                'description' => 'Payment due within 7 days.',
                'is_active' => true,
            ],
            [
                'code' => 'NET14',
                'name' => '14 Days',
                'days' => 14,
                'description' => 'Payment due within 14 days.',
                'is_active' => true,
            ],
            [
                'code' => 'NET30',
                'name' => '30 Days',
                'days' => 30,
                'description' => 'Payment due within 30 days.',
                'is_active' => true,
            ],
            [
                'code' => 'NET60',
                'name' => '60 Days',
                'days' => 60,
                'description' => 'Payment due within 60 days.',
                'is_active' => true,
            ],
        ];

        foreach ($terms as $term) {
            PaymentTerm::updateOrCreate(
                [
                    'code' => $term['code'],
                ],
                $term
            );
        }
    }
}