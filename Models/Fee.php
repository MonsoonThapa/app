<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fee extends Model
{
    protected $fillable = [
        'transaction_id',
        'studentid',
        'paid_amount',
        'inword',
        'remark',
        'modes',
        'upload_user',
        'delete_user',
        'delete_status',
    ];


}

