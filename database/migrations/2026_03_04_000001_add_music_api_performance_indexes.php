<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds composite indexes for Music module API queries:
 *  - music_album listing (status, for_kids, id)
 *  - songs listing      (music_album_id+status, reciter_id+status)
 *  - song_favourites    (user_id+music_album_id, user_id+song_id)
 *  - song_durations     (song_id+user_id)
 *  - song_translations  (song_id, locale)
 */
class AddMusicApiPerformanceIndexes extends Migration
{
    public function up(): void
    {
        // music_album table
        if (Schema::hasTable('music_album')) {
            Schema::table('music_album', function (Blueprint $table) {
                if (!$this->hasIndex('music_album', 'music_album_status_for_kids_id_index')) {
                    $table->index(['status', 'for_kids', 'id'], 'music_album_status_for_kids_id_index');
                }
            });
        }

        // songs table
        if (Schema::hasTable('songs')) {
            Schema::table('songs', function (Blueprint $table) {
                if (!$this->hasIndex('songs', 'songs_music_album_id_status_index')) {
                    $table->index(['music_album_id', 'status'], 'songs_music_album_id_status_index');
                }
                if (!$this->hasIndex('songs', 'songs_reciter_id_status_index')) {
                    $table->index(['reciter_id', 'status'], 'songs_reciter_id_status_index');
                }
            });
        }

        // song_favourites table
        if (Schema::hasTable('song_favourites')) {
            Schema::table('song_favourites', function (Blueprint $table) {
                if (!$this->hasIndex('song_favourites', 'song_favs_user_album_index')) {
                    $table->index(['user_id', 'music_album_id'], 'song_favs_user_album_index');
                }
                if (!$this->hasIndex('song_favourites', 'song_favs_user_song_index')) {
                    $table->index(['user_id', 'song_id'], 'song_favs_user_song_index');
                }
            });
        }

        // song_durations table (used by songs() left join)
        if (Schema::hasTable('song_durations')) {
            Schema::table('song_durations', function (Blueprint $table) {
                if (!$this->hasIndex('song_durations', 'song_durations_song_user_index')) {
                    $table->index(['song_id', 'user_id'], 'song_durations_song_user_index');
                }
            });
        }

        // song_translations table
        if (Schema::hasTable('song_translations')) {
            Schema::table('song_translations', function (Blueprint $table) {
                if (!$this->hasIndex('song_translations', 'song_translations_song_locale_index')) {
                    $table->index(['song_id', 'locale'], 'song_translations_song_locale_index');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('music_album')) {
            Schema::table('music_album', function (Blueprint $table) {
                if ($this->hasIndex('music_album', 'music_album_status_for_kids_id_index')) {
                    $table->dropIndex('music_album_status_for_kids_id_index');
                }
            });
        }

        if (Schema::hasTable('songs')) {
            Schema::table('songs', function (Blueprint $table) {
                if ($this->hasIndex('songs', 'songs_music_album_id_status_index')) {
                    $table->dropIndex('songs_music_album_id_status_index');
                }
                if ($this->hasIndex('songs', 'songs_reciter_id_status_index')) {
                    $table->dropIndex('songs_reciter_id_status_index');
                }
            });
        }

        if (Schema::hasTable('song_favourites')) {
            Schema::table('song_favourites', function (Blueprint $table) {
                if ($this->hasIndex('song_favourites', 'song_favs_user_album_index')) {
                    $table->dropIndex('song_favs_user_album_index');
                }
                if ($this->hasIndex('song_favourites', 'song_favs_user_song_index')) {
                    $table->dropIndex('song_favs_user_song_index');
                }
            });
        }

        if (Schema::hasTable('song_durations')) {
            Schema::table('song_durations', function (Blueprint $table) {
                if ($this->hasIndex('song_durations', 'song_durations_song_user_index')) {
                    $table->dropIndex('song_durations_song_user_index');
                }
            });
        }

        if (Schema::hasTable('song_translations')) {
            Schema::table('song_translations', function (Blueprint $table) {
                if ($this->hasIndex('song_translations', 'song_translations_song_locale_index')) {
                    $table->dropIndex('song_translations_song_locale_index');
                }
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        return collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]))->isNotEmpty();
    }
}
