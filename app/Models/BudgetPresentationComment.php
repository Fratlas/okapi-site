<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetPresentationComment extends Model
{
    protected $fillable = [
        'row_key',
        'commentaire',
    ];
}
