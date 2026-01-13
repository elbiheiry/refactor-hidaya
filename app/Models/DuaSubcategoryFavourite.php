<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\AthkarSubcategory;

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
}
