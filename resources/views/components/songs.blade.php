@foreach ($data as $module => $songs)
    <div class="row">
        <div class="col-12">
            @if ($songs->count() > 0)
                <label for="song_id" class="control-label label-custom required">
                    {{ App\Enums\PlaylistModule::tryFrom($module)?->label() }}
                </label>
                <div class="form-group @if ($errors->has('song_id')) has-error @endif">
                    {!! Form::select("playlist_audio[$module][]", $songs, null, [
                        'multiple' => true,
                        'class' => 'form-control select2',
                    ]) !!}
                    @if ($errors->has('song_id'))
                        <span class="error">{{ $errors->first('song_id') }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endforeach
