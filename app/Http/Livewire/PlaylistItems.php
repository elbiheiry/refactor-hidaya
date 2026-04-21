<?php

namespace App\Http\Livewire;

use App\Enums\PlaylistModule;
use Modules\Radio\Entities\Playlist;
use Illuminate\View\View;
use Livewire\Component;

class PlaylistItems extends Component
{
    public array $data = [];

    public ?int $playlistId = null;

    protected $listeners = ['itemDeleted', 'dataUpdated'];

    // Prevent Livewire from trying to serialize the playlist model
    protected $except = ['playlist'];

    private string $sessionKey = 'playlist_items_data';

    public function mount($playlist = null): void
    {
        // Handle Playlist model instances
        if ($playlist instanceof Playlist) {
            $this->playlistId = $playlist->id;
            $this->loadPlaylistData($playlist);
        } elseif ($playlist !== null) {
            // If it's not null but not a Playlist model, try to load by ID
            try {
                $playlistModel = Playlist::with('audio.audio')->findOrFail($playlist);
                $this->playlistId = $playlistModel->id;
                $this->loadPlaylistData($playlistModel);
            } catch (\Exception $e) {
                // If playlist not found, treat as new
                $this->playlistId = null;
                $this->restoreDataFromSession();
            }
        } else {
            // For new playlists, only restore data if there are validation errors or old input
            $this->playlistId = null;

            // Check if we're returning from a validation failure
            if ($this->hasValidationErrors() || $this->hasOldInput()) {
                $this->restoreFromOldInput();
                // If no old input, try session as backup
                if (empty($this->data)) {
                    $this->restoreDataFromSession();
                }
            } else {
                // Fresh page load - clear any existing session data
                $this->clearSavedDataSilently();
            }
        }
    }

    private function loadPlaylistData(Playlist $playlist): void
    {
        foreach ($playlist->audio as $audio) {
            if ($audio->audio) {
                $this->data[] = [
                    'module' => PlaylistModule::fromClass(get_class($audio->audio)),
                    'reciter_id' => $audio->audio->reciter_id,
                    'item_id' => $audio->audio_id,
                ];
            }
        }
    }

    public function render(): View
    {
        return view('livewire.playlist-items');
    }

    public function addItem(): void
    {
        $newData = $this->data;
        $newData[] = [
            'module' => null,
            'reciter_id' => null,
            'item_id' => null,
        ];
        $this->data = $newData;
        $this->saveDataToSession();
    }



    public function itemDeleted($index): void
    {
        if (isset($this->data[$index])) {
            unset($this->data[$index]);
            // Re-index array to avoid gaps
            $this->data = array_values($this->data);
            $this->saveDataToSession();
        }
    }

    public function dataUpdated($index, $itemData): void
    {
        if (isset($this->data[$index])) {
            $this->data[$index] = $itemData;
            $this->saveDataToSession();
        }
    }

    public function updated($propertyName): void
    {
        // Auto-save whenever data is updated
        if (strpos($propertyName, 'data.') === 0) {
            $this->saveDataToSession();
        }
    }

    public function saveDataToSession(): void
    {
        // Only save for new playlists when there's meaningful data
        if ($this->isNewPlaylist() && $this->hasMeaningfulData()) {
            session([$this->sessionKey => $this->data]);
        }
    }

    public function restoreDataFromSession(): void
    {
        $savedData = session($this->sessionKey);
        if ($savedData && is_array($savedData)) {
            $this->data = $savedData;
        }
    }

    public function restoreFromOldInput(): void
    {
        $oldData = old('data');
        if ($oldData && is_array($oldData)) {
            $this->data = $oldData;
            // Also save to session for future use during this request
            $this->saveDataToSession();
        }
    }

    private function hasValidationErrors(): bool
    {
        return session()->has('errors') && session('errors')->any();
    }

    private function hasOldInput(): bool
    {
        return !empty(old()) && old('data') !== null;
    }

    public function clearSavedData(): void
    {
        session()->forget($this->sessionKey);
        $this->data = [];
    }

    private function clearSavedDataSilently(): void
    {
        session()->forget($this->sessionKey);
        // Don't clear $this->data here as we might be in the middle of using it
    }

    public function dehydrate(): void
    {
        // Save data before component is dehydrated
        $this->saveDataToSession();
    }

    public function isNewPlaylist(): bool
    {
        return $this->playlistId === null;
    }

    public function hasMeaningfulData(): bool
    {
        if (empty($this->data)) {
            return false;
        }

        // Check if at least one item has meaningful data (module selected)
        foreach ($this->data as $item) {
            if (!empty($item['module'])) {
                return true;
            }
        }

        return false;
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
