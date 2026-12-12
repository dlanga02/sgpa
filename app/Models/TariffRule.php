<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TariffRule extends Model
{
    protected $fillable = ['tariff_id', 'min_consumption', 'max_consumption', 'price_per_m3'];
}
