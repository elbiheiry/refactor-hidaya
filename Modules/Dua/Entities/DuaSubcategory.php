<?php

namespace Modules\Dua\Entities;

use App\Traits\BelongsToTenant;
use App\Interfaces\HasAudio;
use Modules\Reciter\Entities\Reciter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class DuaSubcategory extends Model implements HasAudio, TranslatableContract
{
    use Translatable, BelongsToTenant;

    protected $primaryKey = 'id';
    public $table         = "dua_subcategories";
    protected $appends    = ['is_favourite'];
    public $translatedAttributes = ['title', 'description'];

    protected $fillable = [
        'tenant_id',
        'dua_category_id',
        'type',
        'audio',
        'duration',
        'status',
        'reciter_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = DuaSubcategory::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'dua_subcategories.created_at';
        $order   = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->whereTranslationLike('title', '%' . $search . '%');
        }

        $response = $q->with('category')->orderBy($orderby, $order);
        return $response;
    }

    public function category()
    {
        return $this->BelongsTo(DuaCategory::class, 'dua_category_id', 'id');
    }
    public function getAudioAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getFileAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getIsFavouriteAttribute()
    {
        $user  = Auth::user();
        if (!$user) {
            return 0; // Guest users cannot have favorites
        }
        $count = DuaSubcategoryFavourite::where(['user_id' => $user->id, 'dua_subcategory_id' => $this->id])->count() ?? 0;
        return $count;
    }

    public function singer(): BelongsTo
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }

    public function audioFile(): ?string
    {
        return $this->audio;
    }
}
