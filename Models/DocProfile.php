<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocProfile extends Model
{
    use HasFactory;

    protected $table = 'docprofiles';

    protected $fillable = [
        'unique_id',
        'full_name',
        'dob',
        'gender',
        'purpose',
        'email',
        'phoneno',
        'temp_address',
        'permanent_address',
        'interested_country',
        'father_name',
        'mother_name',
        'grandfather_name',
        'grandmother_name',
        'photo',
        'uploaded_by',
        'edited_by',
    ];

    public function getRouteKeyName()
{
    return 'unique_id';
}

}
