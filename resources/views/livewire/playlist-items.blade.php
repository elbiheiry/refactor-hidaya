<div>
    {{-- Hidden inputs to ensure data is submitted with the form --}}
    @foreach ($this->data as $index => $item)
        <input type="hidden" name="data[{{ $index }}][module]" value="{{ $item['module'] ?? '' }}">
        <input type="hidden" name="data[{{ $index }}][reciter_id]" value="{{ $item['reciter_id'] ?? '' }}">
        <input type="hidden" name="data[{{ $index }}][item_id]" value="{{ $item['item_id'] ?? '' }}">
    @endforeach

    @if(count($this->data) > 0)
        @foreach ($this->data as $index => $item)
            @livewire('playlist-items-row', ['index' => $index, 'module' => $item['module'], 'reciter_id' => $item['reciter_id'], 'item_id' => $item['item_id']], key('playlist-item-' . $index))
        @endforeach
    @else
        <div class="alert alert-secondary text-center">
            <p>No items added yet. Click "Add Item" to start building your playlist.</p>
        </div>
    @endif

    <div class="row">
        <div class="col-12 text-center">
            <button type="button" class="btn btn-primary btn-sm" wire:click="addItem">Add Item</button>
            @if($this->isNewPlaylist() && $this->hasMeaningfulData())
                <button type="button" class="btn btn-outline-secondary btn-sm ml-2" wire:click="clearSavedData">Clear All</button>
            @endif
        </div>
    </div>
</div>
