<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SiteSetting::defaults() as $key => $definition) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                [
                    'group' => $definition['group'],
                    'label' => $definition['label'],
                    'value' => $definition['value'],
                    'is_placeholder' => $definition['is_placeholder'],
                ]
            );
        }
    }
}