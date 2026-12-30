<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    protected $fillable = [
        'about_text',
        'instagram_url',
        'facebook_url',
        'address',
        'email',
        'phone',
    ];

    /**
     * Format nomor telepon lokal (08...) menjadi format internasional WhatsApp (628...).
     */
    public static function formatWhatsapp(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }
}
