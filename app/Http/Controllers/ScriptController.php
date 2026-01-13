<?php

namespace App\Http\Controllers;

use App\Models\AthkarCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Quran;
use App\Models\TempDua;
use App\Models\TempSubdua;
use App\Models\TempReciter;
use App\Models\Chapter;
use App\Models\Verse;
use Modules\Dua\Entities\DuaCategory;
use Modules\Dua\Entities\DuaSubcategory;
use App\Models\MusicAlbum;
use App\Models\Reciter;
use App\Models\Song;
use Modules\Athkar\Entities\AthkarCategory as EntitiesAthkarCategory;

class ScriptController extends Controller
{

    /**
     * verseImport
     * @param  none
     * @return none
     */
    public function verseImport(Request $request)
    {
        $qurans = Quran::selectRaw('quran.*')->get();
        $chapter_id = 0;
        foreach ($qurans as $quran) {
            if ($chapter_id != $quran->SuraID) {
                $chapter = new Chapter;
                $chapter->ar_title = $quran->SuraID;
                $chapter->en_title = $quran->SuraID;
                $chapter->for_kids = 0;
                $chapter->status = 1;
                $chapter->save();
                $chapter_id = $chapter->id;
            }
            $verse = new Verse;
            $verse->chapter_id = $chapter_id;
            $verse->ar_title = $quran->VerseID;
            $verse->en_title = $quran->VerseID;
            $verse->description = $quran->AyahText;
            $verse->status = 1;
            $verse->save();
            //pr($quran,1);
        }
    }

    //en_title,ar_title,hi_title,ur_title,ms_title,id_title,fr_title,tr_title,image,for_kids
    public function duaImport(Request $request)
    {
        $temp_duas = TempDua::selectRaw('temp_duas.*')->get();
        foreach ($temp_duas as $temp_dua) {
            $dua = new DuaCategory;
            $dua->ar_title = $temp_dua->ar_title;
            $dua->en_title = $temp_dua->en_title;
            $dua->image = str_replace(' ', '_', $temp_dua->image);
            $dua->for_kids = $temp_dua->for_kids;
            $dua->status = 1;
            $dua->save();
        }
    }

    //dua_category_id,en_title,ar_title,hi_title,ur_title,ms_title,id_title,fr_title,tr_title,en_description,ar_description,hi_description,ur_description,ms_description,id_description,fr_description,tr_description,type,audio,duration,reciter_id
    public function subduaImport(Request $request)
    {
        $temp_duas = TempSubdua::selectRaw('temp_subduas.*')->get();
        foreach ($temp_duas as $temp_dua) {
            $dua = new DuaSubcategory;
            $dua->ar_title = $temp_dua->ar_title;
            $dua->en_title = $temp_dua->en_title;
            $dua->en_description = $temp_dua->en_description;
            $dua->ar_description = $temp_dua->ar_description;
            $dua->type = $temp_dua->type;
            $dua->dua_category_id = $temp_dua->dua_category_id;
            $dua->audio = $temp_dua->audio;
            $dua->duration = $temp_dua->duration;
            $dua->reciter_id = $temp_dua->reciter_id;
            $dua->status = 1;
            $dua->save();
        }
    }

    //en_title,ar_title,hi_title,ur_title,ms_title,id_title,fr_title,tr_title,en_description,ar_description,hi_description,ur_description,ms_description,id_description,fr_description,tr_description,image,is_favourite
    public function reciterImport(Request $request)
    {
        $temp_reciters = TempReciter::selectRaw('temp_reciters.*')->get();
        foreach ($temp_reciters as $temp_reciter) {
            $reciter = new Reciter;
            $reciter->ar_title = $temp_reciter->ar_title;
            $reciter->en_title = $temp_reciter->en_title;
            $reciter->en_description = $temp_reciter->en_description;
            $reciter->ar_description = $temp_reciter->ar_description;
            $reciter->image = str_replace(' ', '_', $temp_reciter->image);
            $reciter->is_favourite = $temp_reciter->is_favourite;
            $reciter->status = 1;
            $reciter->save();
        }
    }

    public function CreateSearchColumn()
    {
        $verses = Verse::all()->where('search_title', null);

        foreach ($verses as $verse) {
            $search_title = normalizedArabic($verse->ar_title);
            // $search_title = $search_title);

            $verse->search_title = $search_title;

            $verse->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForChapters()
    {
        $chapters = Chapter::all();

        foreach ($chapters as $chapter) {
            $search_title = normalizedArabic($chapter->ar_title);
            // $search_title = $search_title);

            $chapter->search_title = $search_title;

            $chapter->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForReciters()
    {
        $reciters = Reciter::all();

        foreach ($reciters as $reciter) {
            $search_title = normalizedArabic($reciter->ar_title);
            // $search_title = $search_title);
            $search_description = normalizedArabic($reciter->ar_description);
            // $search_description = $search_description);

            $reciter->search_title = $search_title;
            $reciter->search_description = $search_description;

            $reciter->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForDuas()
    {
        $duas = DuaCategory::all();

        foreach ($duas as $dua) {
            $search_title = normalizedArabic($dua->ar_title);

            $dua->search_title = $search_title;

            $dua->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForAthkar()
    {
        $athkars = EntitiesAthkarCategory::all();

        foreach ($athkars as $athkar) {
            $search_title = normalizedArabic($athkar->ar_title);

            $athkar->search_title = $search_title;

            $athkar->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForAnasheed()
    {
        $athkars = MusicAlbum::all();

        foreach ($athkars as $athkar) {
            $search_title = normalizedArabic($athkar->ar_title);

            $athkar->search_title = $search_title;

            $athkar->save();
        }

        dd('done');
    }

    public function CreateSearchColumnForSongs()
    {
        $athkars = Song::all();

        foreach ($athkars as $athkar) {
            $search_title = normalizedArabic($athkar->ar_title);

            $athkar->search_title = $search_title;

            $athkar->save();
        }

        dd('done');
    }
}
