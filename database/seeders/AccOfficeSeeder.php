<?php

namespace Database\Seeders;

use App\Models\Accounting\AccOffice;
use Illuminate\Database\Seeder;

class AccOfficeSeeder extends Seeder
{
    public function run(): void
    {
        $offices = [
            [
                'code' => 10001,
                'name' => 'PFD Enorsia UK',
                'country_code' => 'GB',
                'default_currency_code' => 'GBP',
                'address' => 'PFD Enorsia UK Ltd, First Floor, The Skill Centre, Twickenham Trading Estate, Rugby Road, Twickenham, TW1 1DQ, London, United Kingdom.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 10002,
                'name' => 'PFD Enorsia BD',
                'country_code' => 'BD',
                'default_currency_code' => 'BDT',
                'address' => '51 Madani Avenue, Level 8, Grameen Banglar Akshay Tower, Dhaka 1212, Bangladesh',
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($offices as $office) {
            AccOffice::query()->updateOrCreate(
                ['code' => $office['code']],
                $office
            );
        }
    }
}
