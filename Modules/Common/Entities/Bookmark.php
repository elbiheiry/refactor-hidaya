<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Quran\Entities\Chapter;
use Modules\Reciter\Entities\Reciter;
use Modules\Reciter\Entities\ReciterChapter;
use Modules\User\Entities\User;

class Bookmark extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'chapter_id', 'verse_number', 'reciter_id', 'reciter_chapter_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reciter()
    {
        return $this->belongsTo(Reciter::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function reciterChapter()
    {
        return $this->belongsTo(ReciterChapter::class);
    }
}
