<?php

namespace Modules\Reciter\Entities;

use App\Interfaces\HasAudio;
use Modules\Common\Entities\Bookmark;
use Modules\Quran\Entities\Chapter;
use Illuminate\Database\Eloquent\Model;

class ReciterChapter extends Model implements HasAudio
{
    protected $appends = ['wav_file'];

    protected $fillable = [
        'reciter_id',
        'chapter_id',
        'file',
        'type',
        'file_duration',
        'status',
        'en_lyrics',
        'ar_lyrics',
        'fr_lyrics',
        'ur_lyrics',
        'hi_lyrics',
        'id_lyrics',
        'ms_lyrics',
        'tr_lyrics',
        'en_lyrics_time',
        'ar_lyrics_time',
        'fr_lyrics_time',
        'ur_lyrics_time',
        'hi_lyrics_time',
        'id_lyrics_time',
        'ms_lyrics_time',
        'tr_lyrics_time',
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $input = null)
    {
        $q = self::select('reciter_chapters.*', 'chapters.en_title')
            ->leftJoin('reciters', 'reciters.id', '=', 'reciter_chapters.reciter_id')
            ->leftJoin('chapters', 'chapters.id', '=', 'reciter_chapters.chapter_id')
            ->where('reciter_chapters.id', '>', 0);
        if (isset($input['chapter_id']) && $input['chapter_id'] != "") {
            $q->where('reciter_chapters.chapter_id', $input['chapter_id']);
        }
        if (isset($input['reciter_id']) && $input['reciter_id'] != "") {
            $q->where('reciter_chapters.reciter_id', $input['reciter_id']);
        }
        $orderby = $orderby ? $orderby : 'reciter_chapters.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('chapters.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('chapters.ar_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('reciters.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('reciters.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function getFileAttribute($value)
    {
        return file_checker($value, 'audio');
    }
    public function getEnLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getArLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getFrLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getUrLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getHiLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getIdLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getMsLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function getTrLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
    public function reciter()
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }
    public function singer()
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }
    public function getWavFileAttribute()
    {
        if ($this->file != "") {
            return str_replace('.mp3', '.wav', $this->file);
        }
        return "";
    }

    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    public function audioFile(): ?string
    {
        return $this->file;
    }
}
