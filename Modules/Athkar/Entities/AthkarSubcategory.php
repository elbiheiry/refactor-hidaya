<?php

namespace Modules\Athkar\Entities;

use App\Traits\BelongsToTenant;
use App\Interfaces\HasAudio;
use Modules\Reciter\Entities\Reciter;
use Illuminate\Database\Eloquent\Model;
use Modules\Athkar\Entities\AthkarSubcategoryFavourite;
use Illuminate\Support\Facades\Auth;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

class AthkarSubcategory extends Model implements HasAudio, TranslatableContract
{
    use Translatable, BelongsToTenant;

    protected $primaryKey = 'id';
    public $table = "athkar_subcategories";
    public $translatedAttributes = ['title', 'description'];
    protected $appends = ['is_favourite'];

    protected $fillable = [
        'tenant_id',
        'athkar_category_id',
        'type',
        'audio',
        'duration',
        'status',
        'reciter_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby = $orderby ? $orderby : 'athkar_subcategories.created_at';
        $order = $order ? $order : 'desc';

        if ($orderby === 'title') {
            $orderby = 'athkar_subcategories.created_at';
        }

        if ($search && !empty($search)) {
            $q->whereTranslationLike('title', '%' . $search . '%');
        }

        $response = $q->with('category')->orderBy($orderby, $order);
        return $response;
    }

    public function category()
    {
        return $this->BelongsTo(AthkarCategory::class, 'athkar_category_id', 'id');
    }

    public function getAudioAttribute($value)
    {
        return file_checker($value, '');
    }

    public function getIsFavouriteAttribute()
    {
        $userId = Auth::id();
        if (!$userId) {
            return 0; // Guest users cannot have favorites
        }
        return AthkarSubcategoryFavourite::where(['user_id' => $userId, 'athkar_subcategory_id' => $this->id])->count() ?? 0;
    }

    public function singer()
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }

    public function audioFile(): ?string
    {
        return $this->audio;
    }
}
