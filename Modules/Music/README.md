# Music Module

This module handles all music and song-related functionality for the Hidaya application, including music albums (anasheed), songs, and favourites.

## Features

- Music album management (Anasheed)
- Song management with multi-language support
- Song favourites
- Song duration tracking
- Kids music filtering
- Reciter integration
- Album banners
- Audio/video file handling
- Multi-format support (MP3, WAV, M4A, etc.)

## Structure

```
Music/
├── Config/
│   └── config.php
├── Database/
│   └── Migrations/
│       ├── 2023_12_14_075211_create_music_album_table.php
│       ├── 2023_12_14_075211_create_songs_table.php
│       ├── 2023_12_14_075211_create_song_favourites_table.php
│       ├── 2023_12_14_075211_create_song_durations_table.php
│       ├── 2024_06_09_130631_normalize_inputs_in_music_album_table.php
│       └── 2024_06_09_130910_normalize_inputs_in_songs_table.php
├── Entities/
│   ├── MusicAlbum.php
│   ├── Song.php
│   ├── SongFavourite.php
│   └── SongDuration.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── MusicAlbumController.php
│   │   │   ├── MusicController.php
│   │   │   └── SongController.php
│   │   └── Api/
│   │       └── MusicAlbumController.php
│   ├── Middleware/
│   └── Requests/
│       ├── MusicAlbumRequest.php
│       └── SongRequest.php
├── Providers/
│   ├── MusicServiceProvider.php
│   └── RouteServiceProvider.php
├── Resources/
│   └── views/
│       └── admin/
│           ├── music/
│           ├── music_album/
│           └── song/
├── Routes/
│   ├── api.php
│   └── web.php
└── Tests/
```

## API Endpoints

### Authenticated Routes
- `POST /api/music_album` - Get list of music albums (anasheed)
- `POST /api/songs` - Get songs from a music album
- `POST /api/song-favourite` - Mark/unmark song as favourite
- `GET /api/song-favourite-list` - Get user's favourite songs
- `GET /api/album-banners` - Get album banners

### Admin Routes
- `GET /admin/music_album` - Music album management page
- `POST /admin/music_album` - Create new music album
- `GET /admin/music_album/{id}/edit` - Edit music album
- `PUT /admin/music_album/{id}` - Update music album
- `DELETE /admin/music_album/{id}` - Delete music album
- `GET /admin/music_album/update_status` - Update album status

- `GET /admin/song` - Song management page
- `POST /admin/song` - Create new song
- `GET /admin/song/{id}/edit` - Edit song
- `PUT /admin/song/{id}` - Update song
- `DELETE /admin/song/{id}` - Delete song
- `GET /admin/song/update_status` - Update song status

- `GET /admin/music` - AzuraRadio music management
- `POST /admin/music` - Create new AzuraRadio song
- `GET /admin/music/{id}/edit` - Edit AzuraRadio song
- `PUT /admin/music/{id}` - Update AzuraRadio song
- `DELETE /admin/music/{id}` - Delete AzuraRadio song

## Components

### Entities
- **MusicAlbum**: Music album model with multi-language support
- **Song**: Song model with audio/video support
- **SongFavourite**: User's favourite songs
- **SongDuration**: Track listening duration per user

### Controllers

#### Admin Controllers
- **MusicAlbumController**: Admin CRUD for music albums
- **SongController**: Admin CRUD for songs
- **MusicController**: Admin interface for AzuraRadio music

#### API Controllers
- **MusicAlbumController**: API endpoints for music albums, songs, and favourites

### Requests
- **MusicAlbumRequest**: Validation for music album create/update
- **SongRequest**: Validation for song create/update

## Usage

### Getting Music Albums

```php
use Modules\Music\Entities\MusicAlbum;

// Get all music albums
$albums = MusicAlbum::where('status', 1)->get();

// Get albums for kids
$kidsAlbums = MusicAlbum::where('status', 1)
    ->where('for_kids', 1)
    ->get();
```

### Getting Songs

```php
use Modules\Music\Entities\Song;

// Get songs from an album
$songs = Song::where('music_album_id', $albumId)
    ->where('status', 1)
    ->get();

// Get songs by reciter
$songs = Song::where('reciter_id', $reciterId)
    ->where('status', 1)
    ->get();
```

### Managing Favourites

```php
use Modules\Music\Entities\SongFavourite;
use Illuminate\Support\Facades\Auth;

// Add song to favourites
$favourite = new SongFavourite();
$favourite->user_id = Auth::id();
$favourite->music_album_id = $albumId;
$favourite->song_id = $songId;
$favourite->save();

// Remove from favourites
SongFavourite::where(['user_id' => Auth::id(), 'song_id' => $songId])->delete();

// Get user's favourites
$favourites = SongFavourite::where('user_id', Auth::id())->get();
```

## Multi-Language Support

All music albums and songs support the following languages:
- Arabic (ar)
- English (en)
- French (fr)
- Urdu (ur)
- Hindi (hi)
- Indonesian (id)
- Malay (ms)
- Turkish (tr)

## Audio Format Support

Supported audio formats:
- MP3
- WAV
- M4A
- FLAC
- AAC
- WMA
- MPEG
- MP4 (video)

## Migration Notes

This module was created by extracting music and song functionality from:
- `app/Models/MusicAlbum.php`
- `app/Models/Song.php`
- `app/Models/SongFavourite.php`
- `app/Models/SongDuration.php`
- `app/Http/Controllers/Admin/MusicAlbumController.php`
- `app/Http/Controllers/Admin/SongController.php`
- `app/Http/Controllers/Admin/MusicController.php`
- `app/Http/Controllers/Api/MusicAlbumController.php`
- `app/Http/Requests/Music/MusicAlbumRequest.php`
- `app/Http/Requests/Music/SongRequest.php`

All references have been updated to use the new module namespace: `Modules\Music\`

## Dependencies

- Reciter Module (for singer/reciter relationships)
- VIDEOSTREAM library (for audio duration extraction)
- AzuraRadio integration (for radio station music management)
