<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'unique_id',
        'document_name',
        'document_file',
        'description',
    ];
}
