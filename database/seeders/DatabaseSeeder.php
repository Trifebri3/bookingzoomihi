<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\User;
use App\Models\ZoomAccount;
use App\Models\ZoomHost;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'dti@instituthijauindonesia.or.id'],
            [
                'name' => 'Direktorat Teknologi Informasi IHI',
                'password' => Hash::make('IHIDti2026!'),
                'role' => 'super_admin',
                'unit_name' => 'Direktorat Teknologi Informasi',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@instituthijauindonesia.or.id'],
            [
                'name' => 'Admin Operasional IHI',
                'password' => Hash::make('IHIAdmin2026!'),
                'role' => 'admin',
                'unit_name' => 'Sekretariat & Operasional',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'tri@instituthijauindonesia.or.id'],
            [
                'name' => 'Tri Febriansah',
                'password' => Hash::make('IHIStaff2026!'),
                'role' => 'user',
                'unit_name' => 'Program & Inovasi',
                'email_verified_at' => now(),
            ]
        );

        $account1 = ZoomAccount::updateOrCreate(
            ['account_email' => 'zoom1@instituthijauindonesia.or.id'],
            [
                'name' => 'Zoom Utama IHI (Room 1)',
                'zoom_user_id' => 'me',
                'max_concurrent' => 1,
                'is_active' => true,
                'notes' => 'Akun Zoom institusi utama untuk rapat koordinasi, webinar, dan kelas daring.',
            ]
        );

        ZoomHost::updateOrCreate(
            ['email' => 'pic.zoom@instituthijauindonesia.or.id'],
            [
                'zoom_account_id' => $account1->id,
                'name' => 'PIC Zoom Sekretariat IHI',
                'unit_name' => 'Sekretariat IHI',
                'is_active' => true,
            ]
        );

        $settings = [
            'approval_mode' => 'auto', // auto | always_manual | breakout_only
            'reminder_minutes_before' => '30',
            'admin_notification_email' => 'dti@instituthijauindonesia.or.id',
            'default_duration_minutes' => '60',
        ];

        foreach ($settings as $key => $value) {
            SystemSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
