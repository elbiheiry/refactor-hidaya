<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AthkarSubcategoryFavourite extends Model
{
    public function subcategory() {
        return $this->BelongsTo(AthkarSubcategory::class,"athkar_subcategory_id");
    }
}
