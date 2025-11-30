<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Refund extends Model
{
    use HasFactory;

    // Table name (optional if it follows Laravel's naming convention)
    protected $table = 'refunds';

    // Mass assignable fields
    protected $fillable = [
        'transaction_id',
        'studentid',
        'modes',
        'paid_amount',
        'inword',
        'remark',
        'upload_user',
        'delete_user',
        'delete_status',
    ];

}
