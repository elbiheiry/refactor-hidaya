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
            'reciters' => Reciter::query()
                ->whereStatus(true)
                ->with('translations')
                ->get()
                ->sortBy('title')
                ->pluck('title', 'id'),
            'items' => $this->items(),
        ]);
    }

    public function items(): array
    {
        if ($this->reciter_id && $this->module || $this->module === PlaylistModule::Athkar->value) {
            if ($this->module == PlaylistModule::QuranStreaming->value) {
                return ReciterChapter::query()
                    ->select('id', 'chapter_id', 'reciter_id')
                    ->with('chapter.translations', 'reciter.translations')
                    ->whereHas('chapter')
                    ->whereHas('reciter')
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->orderBy('reciter_id')
                    ->orderBy('chapter_id')
                    ->get()
                    ->mapWithKeys(fn($item) => [$item->id => $item->chapter?->title ?? '-'])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Quran->value) {
                return ReciterVerse::query()
                    ->select(['id', 'verse_id', 'reciter_id'])
                    ->whereHas('verse')
                    ->whereHas('reciter')
                    ->with('verse.translations', 'reciter.translations')
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->get()
                    ->mapWithKeys(fn($item) => [$item->id => $item->verse?->title ?? '-'])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Dua->value) {
                return EntitiesDuaSubcategory::query()
                    ->select('id', 'reciter_id')
                    ->with('translations', 'singer.translations')
                    ->whereType('audio')
                    ->whereHas('singer')
                    ->where('reciter_id', $this->reciter_id)
                    ->orderBy('reciter_id')
                    ->get()
                    ->sortBy('title')
                    ->mapWithKeys(fn($item) => [$item->id => $item->title ?? '-'])
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Athkar->value) {
                return AthkarSubcategory::query()
                    ->whereType('audio')
                    ->whereNotNull('audio')
                    ->with('translations')
                    ->get()
                    ->sortBy('title')
                    ->pluck('title', 'id')
                    ->toArray();
            }

            if ($this->module == PlaylistModule::Anasheed->value) {
                return Song::query()
                    ->whereType('audio')
                    ->where('reciter_id', $this->reciter_id)
                    ->with('translations')
                    ->get()
                    ->sortBy('title')
                    ->pluck('title', 'id')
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
