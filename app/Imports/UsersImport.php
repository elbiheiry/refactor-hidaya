<?php

namespace App\Imports;

use App\Models\User;
use App\Models\Genre;
use App\Models\Subgenre;
use App\Models\Release;
use App\Models\Price;
use App\Models\Label;
use App\Models\Track;
use App\Models\UPC;
use App\Models\ISPC;
use App\Models\Language;
use Auth;
use Maatwebsite\Excel\Concerns\ToModel;

class UsersImport implements ToModel
{
    
    public $release_id = 0;
    public function __construct() {
        $this->Models = new Release();
        $this->Models_Sec = new Track();
        $this->Models_tre = new Genre();
        $this->Models_for = new Subgenre();
        $this->Models_fiv = new Price();
        $this->Models_six = new Label();
        $this->Models_sev = new UPC();
        $this->Models_eig = new Language();
        $this->Models_nin = new ISPC();
        
       
    }
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        if(!empty($row[0]))
        {
            if($row[0]!='PRODUCT TITLE' && $row[0]!='The Songs Around')
            {
                $label_id = $this->getLabel($row[2]);
                $label_text = $this->getLabelTest($label_id);
                $genre_id = $this->getGenre($row[3]);
                $subgenre_id = $this->getSubGenre($row[4]);
                $lang_id = $this->getLang($row[9]);
                $isrc = $this->IRSCheck($row[8]);
                $release =  $this->Models::where('title',$row[0])->first();
                if(!isset($release)){
                    $release = new $this->Models;
                    $release->user_id= Auth::user()->id;
                    $release->track_type= 'MUSIC';
                    $release->title= !empty($row[0])?$row[0]:'';
                    $release->producer_catalogue_number= !empty($row[1])?$row[1]:'';                       
                    $release->label_id= !empty($label_id)?$label_id:0;
                    $release->p_line= !empty($label_text)?$label_text:'';
                    $release->c_line= !empty($label_text)?$label_text:'';
                    $release->genre_id= !empty($genre_id)?$genre_id:0;
                    $release->subgenre_id= !empty($subgenre_id)?$subgenre_id:'';
                    $release->primary_artist= !empty($row[7])?$row[7]:'';
                    $release->production_year = date('Y');
                    $release->save();
                    $this->release_id = $release->id;
                    makeDirectory(storage_path('app/public/albums/upc_'.$release->id));
                }
                else{
                    $this->release_id = $release->id;
                }
            
                $track = $this->Models_Sec::where('ISRC',$row[8])->first();
                    if(!isset($track))
                    {
                        $track = new $this->Models_Sec;
                        $track->release_id = $this->release_id;
                        $track->track_type = 'MUSIC';
                        $track->secondary_track_type = 'original';
                        $track->instrumental = 'No';
                        $track->track_for_the_release = 'No';
                        $track->parental_advisory = 'No';
                        $track->producer_catalogue_number = !empty($row[1])?$row[1]:'';
                        $track->track_number = !empty($row[5])?$row[5]:'';
                        $track->title = !empty($row[6])?$row[6]:'';
                        $track->primary_artist = !empty($row[7])?$row[7]:'';
                        $track->ISRC = $isrc;
                        $track->genre_id= !empty($genre_id)?$genre_id:0;
                        $track->subgenre_id= !empty($subgenre_id)?$subgenre_id:'';
                        $track->title_language  = !empty($lang_id)?$lang_id:0;
                        $track->lyrics_language = !empty($lang_id)?$lang_id:0;
                        $track->producer  = !empty($row[10])?$row[10]:'';
                        $track->composer  = !empty($row[11])?$row[11]:'';
                        $track->author = !empty($row[12])?$row[12]:'';
                        $track->publisher = !empty($row[13])?$row[13]:'';
                        $track->production_year = date('Y');
                        $track->save();                            
                    }                        
            }
        }
    }
    
    
    public function getLabel($data){
        if(!empty($data))
        {
            $label =  $this->Models_six::where('title',$data)->first();
            if(!isset($label))
            {
               $label = new $this->Models_six;
               $label->title = $data;
               $label->status = 1;
               $label->save();
            }
            return $label->id;
        }else{
           return 0;           
        }
    }
    public function getLabelTest($data){
        if(!empty($data))
        {        
           $label =  $this->Models_six::where('id',$data)->first();       
            return $label->title;
        }
    }
    
    public function getGenre($data){        
       $label =  $this->Models_tre::whereRaw('LOWER(title) ' . 'LIKE ' . '"%' . strtolower($data) . '%"')->first();  
        return isset($label->id)?$label->id:0;
    }
    
    public function getSubGenre($data){        
       $label =  $this->Models_for::whereRaw('LOWER(title) ' . 'LIKE ' . '"%' . strtolower($data) . '%"')->first();     
    return isset($label->id)?$label->id:0;
    }
    
    public function getLang($data){        
       $label =  $this->Models_eig::whereRaw('LOWER(title) ' . 'LIKE ' . '"%' . strtolower($data) . '%"')->first();     
    return isset($label->language_code)?$label->language_code:0;
    }
    
    public function IRSCheck($data){        
        $label =  $this->Models_nin::whereRaw('LOWER(value) ' . 'LIKE ' . '"%' . strtolower($data) . '%"')->first();
        if(isset($label)){
            $data =   $this->Models_nin::get()->count();
            $isrc = 'IN-S7A-15-'.(10000+($data+1));         
        }
        else{
            if(!empty($data))
            {
               $isrc = $data;
            }else{
                $data =   $this->Models_nin::get()->count();
               $isrc = 'IN-S7A-15-'.(10000+($data+1));      
            }
        }
        $ipsc =  new $this->Models_nin;
        $ipsc->key_value='ISRC';
        $ipsc->value=$isrc;
        $ipsc->save();
        return $isrc;
    }
}
