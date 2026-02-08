<?php

namespace Modules\Cms\Entities;

use Illuminate\Database\Eloquent\Model;

class CmsTranslation extends Model
{
    protected $fillable = ['title', 'description'];
}
