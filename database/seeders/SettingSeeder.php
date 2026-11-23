<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'site_name', 'value' => 'FITWISE', 'group' => 'general', 'type' => 'text', 'description' => 'اسم المنصة'],
            ['key' => 'site_logo', 'value' => null, 'group' => 'general', 'type' => 'image', 'description' => 'الشعار'],
            ['key' => 'primary_color', 'value' => '#059669', 'group' => 'ui', 'type' => 'color', 'description' => 'اللون الأساسي'],
            ['key' => 'hero_title', 'value' => null, 'group' => 'ui', 'type' => 'text', 'description' => 'عنوان الصفحة الرئيسية (فارغ = النص الافتراضي المترجم)'],
            ['key' => 'hero_subtitle', 'value' => null, 'group' => 'ui', 'type' => 'text', 'description' => 'العنوان الفرعي (فارغ = الافتراضي)'],
            ['key' => 'contact_email', 'value' => 'hello@fitwise.app', 'group' => 'contact', 'type' => 'text', 'description' => 'بريد التواصل'],
            ['key' => 'contact_phone', 'value' => null, 'group' => 'contact', 'type' => 'text', 'description' => 'هاتف التواصل'],
            ['key' => 'social_instagram', 'value' => null, 'group' => 'social', 'type' => 'text', 'description' => 'انستغرام'],
            ['key' => 'social_facebook', 'value' => null, 'group' => 'social', 'type' => 'text', 'description' => 'فيسبوك'],
            ['key' => 'free_plan_rebuilds_per_week', 'value' => '1', 'group' => 'plans', 'type' => 'number', 'description' => 'إعادة بناء الخطة للباقة المجانية أسبوعياً (المرجع: config/fitwise.php)'],
        ];

        foreach ($settings as $setting) {
            // Idempotent: never overwrite values an admin already changed.
            Setting::query()->firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
