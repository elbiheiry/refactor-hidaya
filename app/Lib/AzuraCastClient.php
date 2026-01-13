<?php

namespace App\Lib;

use Illuminate\Support\Facades\Http;

class AzuraCastClient
{
    public static function __callStatic($name, $arguments)
    {
        return Http::baseUrl('http://18.219.85.181/api')
            ->withToken('bcbe24f88c080912:ccedee127bc3145b21d51369d6f42357')
            ->asJson()
            ->$name(...$arguments);
    }
}
