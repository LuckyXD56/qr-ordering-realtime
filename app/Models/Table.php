<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    protected $fillable = ['name', 'status', 'qr_token'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function generateQrToken()
    {
        $this->update(['qr_token' => \Illuminate\Support\Str::random(16)]);
    }
}
