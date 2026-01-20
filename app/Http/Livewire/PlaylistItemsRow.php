<?php

namespace App\Http\Livewire;

use Modules\Music\Entities\Song;
use Modules\Reciter\Entities\{Reciter, ReciterChapter, ReciterVerse};
use Modules\Athkar\Entities\AthkarSubcategory;
use Livewire\Component;
use Illuminate\View\View;
use App\Enums\PlaylistModule;
use Modules\Dua\Entities\DuaSubcategory as EntitiesDuaSubcategory;

class PlaylistItemsRow extends Component
{
    public int $index;

    public ?string $module = null;

    public ?int $reciter_id = null;

    public ?int $item_id = null;

    public function updated($propertyName): void
    {
        // Emit event to parent component when any property is updated
        $this->emitUp('dataUpdated', $this->index, [
            'module' => $this->module,
            'reciter_id' => $this->reciter_id,
            'item_id' => $this->item_id,
        ]);

        // Clear item_id when module or reciter changes
        if (in_array($propertyName, ['module', 'reciter_id'])) {
            $this->item_id = null;
        }
    }

    public function render(): View
    {
        return view('livewire.playlist-items-row', [
            'modules' => $this->modules(),
            'reciters' => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'items' => $this->items(),
        ]);
    }

    public function items(): array
    {
        if ($this->reciter_id && $this->module || $this->module === PlaylistModule::Athkar->value) {
            if ($this->module == PlaylistModule::QuranStreaming->value) {
                return ReciterChapter::query()
                    ->select('id', 'chapter_id', 'reciter_id')
                    ->with('chapter:en_title,id', 'reciter:en_title,id')
                    ->whereHas('chapter')
                    ->whereHas('reciter')
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->orderBy('reciter_id')
                    ->orderBy('chapter_id')
                    ->get()
                    ->mapWithKeys(fn($item) => [$item->id => "{$item->chapter->en_title}"])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Quran->value) {
                return ReciterVerse::query()
                    ->select(['id', 'verse_id', 'reciter_id'])
                    ->whereHas('verse')
                    ->whereHas('reciter')
                    ->with('verse:en_title,id', 'reciter:en_title,id')
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->get()
                    ->mapWithKeys(fn($item) => [$item->id => "{$item->verse->en_title}"])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Dua->value) {
                return EntitiesDuaSubcategory::query()
                    ->select('id', 'reciter_id', 'en_title')
                    ->with('singer:en_title,id')
                    ->whereType('audio')
                    ->whereHas('singer')
                    ->where('reciter_id', $this->reciter_id)
                    ->orderBy('reciter_id')
                    ->orderBy('en_title')
                    ->get()
                    ->mapWithKeys(fn($item) => [$item->id => "{$item->en_title}"])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Athkar->value) {
                return AthkarSubcategory::query()
                    ->whereType('audio')
                    ->whereNotNull('audio')
                    ->orderBy('en_title')
                    ->pluck('en_title', 'id')
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Anasheed->value) {
                return Song::query()
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->orderBy('en_title')
                    ->pluck('en_title', 'id')
                    ->toArray();
            }
        }
        return [];
    }

    protected function modules(): array
    {
        return [
            'DUA' => 'Dua',
            'ANASHEED' => 'Anasheed',
            'QURAN' => 'Quran',
            'QURAN_STREAMING' => 'Quran Streaming',
            'ATHKAR' => 'Athkar'
        ];
    }
}
