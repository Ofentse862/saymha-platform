<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    protected $fillable = ['kind', 'name', 'email', 'organisation', 'subject', 'message', 'status', 'handled_by'];
}
