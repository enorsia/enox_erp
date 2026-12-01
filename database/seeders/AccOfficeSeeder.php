<?php

namespace Database\Seeders;

use App\Models\Accounting\AccOffice;
use Illuminate\Database\Seeder;

class AccOfficeSeeder extends Seeder
{
    public function run(): void
    {
        $parent = AccOffice::query()->updateOrCreate(
            ['code' => '10000'],
            [
                'name' => 'PFD Enorsia UK LTD',
                'currency' => 'GBP',
                'country_code' => 'UK',
                'parent_id' => null,
            ]
        );

        AccOffice::query()->updateOrCreate(
            ['code' => '20000'],
            [
                'name' => 'Bangladesh',
                'currency' => 'BDT',
                'country_code' => 'BD',
                'parent_id' => $parent->id,
            ]
        );

        AccOffice::query()->updateOrCreate(
            ['code' => '30000'],
            [
                'name' => 'United Kingdom',
                'currency' => 'GBP',
                'country_code' => 'UK',
                'parent_id' => $parent->id,
            ]
        );
    }
}