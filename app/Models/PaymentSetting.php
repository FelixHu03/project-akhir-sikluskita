<?php

namespace App\Models;

use Database\Factories\PaymentSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    /** @use HasFactory<PaymentSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'id', 'bank_enabled', 'bank_name', 'account_number', 'account_holder',
        'qris_enabled', 'qris_image', 'qris_merchant',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['bank_enabled' => 'boolean', 'qris_enabled' => 'boolean'];
    }

    /** @return array<string, array<string, string>> */
    public static function instructions(): array
    {
        $setting = static::query()->find(1);
        $instructions = [];

        if ($setting?->bank_enabled && filled($setting->bank_name) && filled($setting->account_number) && filled($setting->account_holder)) {
            $instructions['bank_transfer'] = [
                'label' => 'Transfer bank',
                'bank_name' => $setting->bank_name,
                'account_number' => $setting->account_number,
                'account_holder' => $setting->account_holder,
            ];
        }

        if ($setting?->qris_enabled && filled($setting->qris_image) && filled($setting->qris_merchant)) {
            $instructions['qris'] = [
                'label' => 'QRIS',
                'image' => $setting->qris_image,
                'merchant' => $setting->qris_merchant,
            ];
        }

        return $instructions;
    }
}
