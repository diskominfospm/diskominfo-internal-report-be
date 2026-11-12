<?php
namespace Infra\Shared\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Infra\Shared\Concerns\HasUuidV7;

class Unit extends BaseModel
{
    use HasUuidV7, SoftDeletes;
}

