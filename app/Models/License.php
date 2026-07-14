<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class License extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'license_key',
        'client_name',
        'hardware_id',
        'fingerprint',
        'expires_at',
        'is_active',
        'status',
        'activated_at',
        'seats_used',
        'max_seats',
        'customer_notes',
        'last_check',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'activated_at' => 'datetime',
        'last_check' => 'datetime',
        'is_active' => 'boolean',
        'seats_used' => 'integer',
        'max_seats' => 'integer',
    ];

    // Automatically generate a unique license key when creating a new license
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($license) {
            if (empty($license->license_key)) {
                $license->license_key = static::generateKey($license->client_name ?? 'SHOP');
            }

            if (empty($license->status)) {
                $license->status = self::STATUS_PENDING;
            }
        });
    }

    public static function generateKey(string $companyName = 'SHOP'): string
    {
        $prefixSource = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($companyName)));
        $prefix = Str::of($prefixSource)->substr(0, 4)->toString();

        if ($prefix === '') {
            $prefix = 'SHOP';
        }

        do {
            $random12 = Str::upper(Str::random(12));
            $key = $prefix . '-' . $random12;
        } while (self::where('license_key', $key)->exists());

        return $key;
    }
}
?>