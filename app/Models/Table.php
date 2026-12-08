<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Table extends Model
{
    protected $fillable = ['name', 'status', 'qr_token'];

    protected $hidden = ['qr_token'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function generateQrToken(): string
    {
        do {
            $token = Str::random(32);
        } while (static::where('qr_token', $token)->where('id', '!=', $this->id)->exists());

        $this->update(['qr_token' => $token]);

        return $token;
    }
}
