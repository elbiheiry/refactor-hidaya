<?php

namespace Modules\Athkar\Entities;

use App\Interfaces\HasAudio;
use Modules\Reciter\Entities\Reciter;
use Illuminate\Database\Eloquent\Model;
use Modules\Athkar\Entities\AthkarSubcategoryFavourite;
use Illuminate\Support\Facades\Auth;

class AthkarSubcategory extends Model implements HasAudio
{
    protected $primaryKey = 'id';
    public $table = "athkar_subcategories";
    protected $appends = ['is_favourite'];

    protected $fillable = [
        'ar_title',
        'en_title',
        'fr_title',
        'ur_title',
        'hi_title',
        'id_title',
        'ms_title',
        'tr_title',
        'athkar_category_id',
        'ar_description',
        'en_description',
        'fr_description',
        'ur_description',
        'hi_description',
        'id_description',
        'ms_description',
        'tr_description',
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

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('athkar_subcategories.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('athkar_subcategories.ar_title', 'LIKE', '%' . $search . '%');
            });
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
        return AthkarSubcategoryFavourite::where(['user_id' => Auth::id(), 'athkar_subcategory_id' => $this->id])->count() ?? 0;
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
