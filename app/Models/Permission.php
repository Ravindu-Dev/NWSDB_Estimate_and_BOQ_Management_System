<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** @property string $key */
#[Fillable(['key', 'description'])]
class Permission extends Model
{
    public $timestamps = false;
}
