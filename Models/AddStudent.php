<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AddStudent extends Model
{
    use HasFactory;

    protected $table = 'addstudents';


    protected $fillable = [
        'unique_id',
        'full_name',
        'email',
        'dob',
        'gender',
        'address',
        'phoneno',
        'remaining_fee',
        'photo_pp',
        'form_front',
        'back_front',
        'course',
        'totalfee',
        'uploaded_by',
        'edited_by'
    ];
}
