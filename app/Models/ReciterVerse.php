<?php

namespace App\Models;

use App\Interfaces\HasAudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ReciterVerse extends Model implements HasAudio
{
    protected $appends = ['wav_file', 'is_favourite'];
    protected $fillable = [
        'verse_id',
        'reciter_id',
        'chapter_id',
        'file',
        'type',
        'file_duration',
        'status',
        'ar_lyrics',
        'en_lyrics',
        'fr_lyrics',
        'ur_lyrics',
        'hi_lyrics',
        'id_lyrics',
        'ms_lyrics',
        'tr_lyrics'
    ];
    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $input = null)
    {
        $q = self::select('reciter_verses.*', 'verses.en_title')
            ->leftJoin('verses', 'verses.id', '=', 'reciter_verses.verse_id')
            ->leftJoin('reciters', 'reciters.id', '=', 'reciter_verses.reciter_id')
            ->leftJoin('chapters', 'chapters.id', '=', 'reciter_verses.chapter_id')
            ->where('reciter_verses.id', '>', 0);
        if (isset($input['chapter_id']) && $input['chapter_id'] != "") {
            $q->where('reciter_verses.chapter_id', $input['chapter_id']);
        }
        if (isset($input['reciter_id']) && $input['reciter_id'] != "") {
            $q->where('reciter_verses.reciter_id', $input['reciter_id']);
        }
        $orderby = $orderby ? $orderby : 'reciter_verses.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('verses.en_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('verses.ar_title', 'LIKE', '%' . $search . '%')
                    ->orWhere('chapters.en_title', 'LIKE', '%' . $search . '%')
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
    public function getLyricsAttribute($value)
    {
        return file_checker($value, '');
    }
    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
    public function verse()
    {
        return $this->belongsTo(Verse::class);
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
    /*public function getM4aFileAttribute(){
        if($this->file!=""){
            return str_replace('.mp3', '.m4a', $this->file);
        }
        return "";
    }*/
    public function getIsFavouriteAttribute()
    {
        $user_id = Auth::user()->id ?? 2;
        $count = ReciterVerseFavourite::where(['user_id' => $user_id, 'reciter_verse_id' => $this->id])->count() ?? 0;
        return $count;
    }


    public function audioFile(): ?string
    {
        return $this->file;
    }
}
