<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $guarded = [];

    protected $casts = ['is_encrypted' => 'boolean'];

    /** Decode a setting value (decrypting when flagged). */
    public function resolvedValue(): mixed
    {
        $raw = $this->is_encrypted && $this->value ? Crypt::decryptString($this->value) : $this->value;

        return is_string($raw) ? json_decode($raw, true) ?? $raw : $raw;
    }

    public static function get(string $key, string $group = 'general', mixed $default = null, int $agencyId = 1): mixed
    {
        $setting = static::where(compact('key', 'group'))->where('agency_id', $agencyId)->first();

        return $setting ? $setting->resolvedValue() : $default;
    }

    public static function put(string $key, mixed $value, string $group = 'general', bool $encrypt = false, int $agencyId = 1): self
    {
        $encoded = is_array($value) ? json_encode($value) : (string) $value;
        if ($encrypt) {
            $encoded = Crypt::encryptString($encoded);
        }

        return static::updateOrCreate(
            ['agency_id' => $agencyId, 'group' => $group, 'key' => $key],
            ['value' => $encoded, 'is_encrypted' => $encrypt],
        );
    }
}
