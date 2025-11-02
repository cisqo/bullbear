<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    // Autorise le remplissage de ces colonnes via create()
    protected $fillable = ['choice', 'fingerprint'];
}
