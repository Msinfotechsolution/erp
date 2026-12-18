<?php

namespace App\Models\Kl;

use Illuminate\Database\Eloquent\Model;

class KlVisit extends Model
{
    protected $fillable = [
        'ip_address',
        'user_agent',
        'page_url',
    ];
}
