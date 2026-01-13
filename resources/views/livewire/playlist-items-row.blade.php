<div class="row my-3">
    <div class="col-md-3">
        <label for="module" class="control-label label-custom required">{!! trans('admin_lang.module') !!}*</label>
        <div class="form-group @if ($errors->has('module')) has-error @endif">
            <select name="data[{{ $index }}][module]" class="form-control" wire:model="module">
                <option value="">Select Module</option>
                @foreach ($modules as $key => $value)
                    <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
            </select>
            @if ($errors->has('module'))
                <span class="error">{{ $errors->first('module') }}</span>
            @endif
        </div>
    </div>

    <div class="col-md-3">
        <label for="reciter_id" class="control-label label-custom required">{!! trans('admin_lang.reciter') !!}*</label>
        <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
            <select name="data[{{ $index }}][reciter_id]" class="form-control" wire:model="reciter_id">
                <option value="">Select Reciter</option>
                @foreach ($reciters as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            @if ($errors->has('reciter_id'))
                <span class="error">{{ $errors->first('reciter_id') }}</span>
            @endif
        </div>
    </div>

    <div class="col-md-5">
        @if (count($items) > 0)
            <label for="reciter_id" class="control-label label-custom required">{!! trans('admin_lang.songs') !!}*</label>
            <div class="form-group @if ($errors->has('reciter_id')) has-error @endif">
                <select name="data[{{ $index }}][item_id]" class="form-control" wire:model="item_id">
                    <option value="">Select Item</option>
                    @foreach ($items as $id => $title)
                        <option value="{{ $id }}">{{ $title }}</option>
                    @endforeach
                </select>
                @if ($errors->has('reciter_id'))
                    <span class="error">{{ $errors->first('reciter_id') }}</span>
                @endif
            </div>
        @endif
    </div>

    <div class="col-md-1 d-flex align-items-center justify-content-end">
        <i class="fas fa-trash-alt text-danger cursor-pointer" wire:click="$emitUp('itemDeleted', {{ $index }})"></i>
    </div>
</div>
