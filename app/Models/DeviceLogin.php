<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A sign-in (or a blocked one) on a device, with the country only (App\Services\DeviceGuard). */
class DeviceLogin extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'user_device_id', 'country', 'blocked'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['blocked' => 'boolean'];
    }
}
