<?php

namespace Modules\Subscription\Entities;

use Illuminate\Database\Eloquent\Model;

class PlanTranslation extends Model
{
    protected $fillable = ['title', 'description'];
}
