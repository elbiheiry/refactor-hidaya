<?php

namespace Modules\Dua\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Athkar\Entities\AthkarSubcategory;

class DuaSubcategoryFavourite extends Model
{
    //
    public function subcategory()
    {
        return $this->BelongsTo(AthkarSubcategory::class, "dua_subcategory_id");
    }

    public function duaSubcategory()
    {
        return $this->BelongsTo(DuaSubcategory::class, "dua_subcategory_id");
    }

    public function category()
    {
        return $this->BelongsTo(DuaCategory::class, "dua_category_id");
    }
}
