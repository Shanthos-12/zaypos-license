<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class License extends Model
{
    protected $fillable = [
        'license_key',
        'client_name',
        'hardware_id',
        'expires_at',
        'is_active',
        'last_check',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_check' => 'datetime',
        'is_active' => 'boolean',
    ];

    // Automatically generate a unique license key when creating a new license
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($license) {
            if (empty($license->license_key)) {
                $license->license_key = static::generateKey();
            }
        });
    }

    public static function generateKey()
    {
        return Str::upper(
            Str::random(4) . '-' .
            Str::random(4) . '-' .
            Str::random(4) . '-' .
            Str::random(4)
        );
    }
}
?>