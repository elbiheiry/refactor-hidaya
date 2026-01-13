<?php

/* !
 * PHP Polyline Encoder
 * 
 */

namespace App\Helpers;

use Laracsv\Export;
use League\Csv\Writer;
use SplTempFileObject;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Collection;
use League\Csv\AbstractCsv as LeagueCsvWriter;
use League\Csv\Reader;

class Exports extends Export {

    public function __construct(LeagueCsvWriter $writer = null) {
        $writer = $writer ? : Writer::createFromFileObject(new SplTempFileObject);
        $writer = $writer->setOutputBOM(Reader::BOM_UTF8);
        $this->csv = $writer;
    }
    
    

}
