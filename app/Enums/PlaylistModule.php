<?php

namespace App\Enums;

use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Dua\Entities\DuaSubcategory;
use Modules\Reciter\Entities\{ReciterChapter, ReciterVerse};
use Modules\Music\Entities\Song;

enum PlaylistModule: string
{
    case QuranStreaming = 'QURAN_STREAMING';
    case Quran          = 'QURAN';
    case Dua            = 'DUA';
    case Athkar         = 'ATHKAR';
    case Anasheed       = 'ANASHEED';

    public function label(): ?string
    {
        return match ($this) {
            self::Dua => 'Dua',
            self::Anasheed => 'Anasheed',
            self::Quran => 'Quran',
            self::QuranStreaming => 'Quran Streaming',
            self::Athkar => 'Athkar',
            default => null,
        };
    }

    public static function fromClass($class): ?string
    {
        return match ($class) {
            DuaSubcategory::class => self::Dua->value,
            Song::class => self::Anasheed->value,
            ReciterChapter::class => self::QuranStreaming->value,
            ReciterVerse::class => self::Quran->value,
            AthkarSubcategory::class => self::Athkar->value,
            default => null,
        };
    }
}
