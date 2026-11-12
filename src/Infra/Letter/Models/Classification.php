<?php

namespace Infra\Letter\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Infra\Shared\Models\BaseModel;

class Classification extends BaseModel
{
    use SoftDeletes;

    protected $table = 'classifications';

    protected $fillable = [
        'name',
        'description',
    ];
}
