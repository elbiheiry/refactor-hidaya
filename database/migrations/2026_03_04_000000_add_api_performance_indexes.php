<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance indexes for API endpoints.
 *
 * Covers the query patterns introduced by:
 *  - AthkarApiController  (getAthkarCategory, getAthkarSubCategory, favourite_list)
 *  - ReelApiController    (listReel, reelDetails, listComment, reelLikeDislike)
 *  - DuaApiController     (getDuaSubCategory, dua_subcategory_favourite_list)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Athkar ────────────────────────────────────────────────────────────
        Schema::table('athkar_categories', function (Blueprint $table) {
            // getAthkarCategory: WHERE status=1 AND for_kids=? ORDER BY id ASC
            if (!$this->hasIndex('athkar_categories', 'idx_athkar_cat_status_kids_id')) {
                $table->index(['status', 'for_kids', 'id'], 'idx_athkar_cat_status_kids_id');
            }
        });

        Schema::table('athkar_subcategories', function (Blueprint $table) {
            // pre-aggregated subcategory COUNT + getAthkarSubCategory filter
            if (!$this->hasIndex('athkar_subcategories', 'idx_athkar_sub_cat_status')) {
                $table->index(['athkar_category_id', 'status'], 'idx_athkar_sub_cat_status');
            }
            // reciter filter
            if (!$this->hasIndex('athkar_subcategories', 'idx_athkar_sub_reciter_status')) {
                $table->index(['reciter_id', 'status'], 'idx_athkar_sub_reciter_status');
            }
        });

        Schema::table('athkar_subcategory_favourites', function (Blueprint $table) {
            // pre-aggregated favourite COUNT per category
            if (!$this->hasIndex('athkar_subcategory_favourites', 'idx_athkar_fav_user_cat')) {
                $table->index(['user_id', 'athkar_category_id'], 'idx_athkar_fav_user_cat');
            }
            // is_favourite JOIN per subcategory
            if (!$this->hasIndex('athkar_subcategory_favourites', 'idx_athkar_fav_user_sub')) {
                $table->index(['user_id', 'athkar_subcategory_id'], 'idx_athkar_fav_user_sub');
            }
        });

        Schema::table('athkar_category_translations', function (Blueprint $table) {
            // Translation JOIN lookups: (athkar_category_id, locale)
            // Already has a unique constraint but ensure a plain covering index exists
            if (!$this->hasIndex('athkar_category_translations', 'idx_athkar_cat_trans_cat_locale')) {
                $table->index(['athkar_category_id', 'locale'], 'idx_athkar_cat_trans_cat_locale');
            }
        });

        Schema::table('athkar_subcategory_translations', function (Blueprint $table) {
            if (!$this->hasIndex('athkar_subcategory_translations', 'idx_athkar_sub_trans_sub_locale')) {
                $table->index(['athkar_subcategory_id', 'locale'], 'idx_athkar_sub_trans_sub_locale');
            }
        });

        // ── Reels ─────────────────────────────────────────────────────────────
        Schema::table('reels', function (Blueprint $table) {
            // listReel main filter: WHERE status=1 ORDER BY id DESC
            if (!$this->hasIndex('reels', 'idx_reels_status_id')) {
                $table->index(['status', 'id'], 'idx_reels_status_id');
            }
        });

        Schema::table('reel_reports', function (Blueprint $table) {
            // pre-aggregated total report count per reel
            if (!$this->hasIndex('reel_reports', 'idx_reel_reports_reel')) {
                $table->index('reel_id', 'idx_reel_reports_reel');
            }
            // pre-aggregated per-user report count
            if (!$this->hasIndex('reel_reports', 'idx_reel_reports_user_reel')) {
                $table->index(['user_id', 'reel_id'], 'idx_reel_reports_user_reel');
            }
        });

        Schema::table('reel_likes', function (Blueprint $table) {
            // likes/dislikes count per reel
            if (!$this->hasIndex('reel_likes', 'idx_reel_likes_reel_type')) {
                $table->index(['reel_id', 'type'], 'idx_reel_likes_reel_type');
            }
            // is_like / is_dislike per user per reel
            if (!$this->hasIndex('reel_likes', 'idx_reel_likes_user_reel_type')) {
                $table->index(['user_id', 'reel_id', 'type'], 'idx_reel_likes_user_reel_type');
            }
        });

        Schema::table('reel_views', function (Blueprint $table) {
            // view count per reel
            if (!$this->hasIndex('reel_views', 'idx_reel_views_reel')) {
                $table->index('reel_id', 'idx_reel_views_reel');
            }
        });

        Schema::table('reel_comments', function (Blueprint $table) {
            // comment count per reel + listComment filter
            if (!$this->hasIndex('reel_comments', 'idx_reel_comments_reel')) {
                $table->index('reel_id', 'idx_reel_comments_reel');
            }
        });

        Schema::table('reel_comment_reports', function (Blueprint $table) {
            // comment report filter in listComment
            if (!$this->hasIndex('reel_comment_reports', 'idx_reel_crpt_comment')) {
                $table->index('reel_comment_id', 'idx_reel_crpt_comment');
            }
            if (!$this->hasIndex('reel_comment_reports', 'idx_reel_crpt_user_comment')) {
                $table->index(['user_id', 'reel_comment_id'], 'idx_reel_crpt_user_comment');
            }
        });

        // ── Dua ───────────────────────────────────────────────────────────────
        Schema::table('dua_subcategory_favourites', function (Blueprint $table) {
            // is_favourite JOIN per subcategory
            if (!$this->hasIndex('dua_subcategory_favourites', 'idx_dua_fav_user_sub')) {
                $table->index(['user_id', 'dua_subcategory_id'], 'idx_dua_fav_user_sub');
            }
            // favourite_list: distinct category IDs + batch load
            if (!$this->hasIndex('dua_subcategory_favourites', 'idx_dua_fav_user_cat')) {
                $table->index(['user_id', 'dua_category_id'], 'idx_dua_fav_user_cat');
            }
        });
    }

    public function down(): void
    {
        $drops = [
            'athkar_categories'              => ['idx_athkar_cat_status_kids_id'],
            'athkar_subcategories'           => ['idx_athkar_sub_cat_status', 'idx_athkar_sub_reciter_status'],
            'athkar_subcategory_favourites'  => ['idx_athkar_fav_user_cat', 'idx_athkar_fav_user_sub'],
            'athkar_category_translations'   => ['idx_athkar_cat_trans_cat_locale'],
            'athkar_subcategory_translations' => ['idx_athkar_sub_trans_sub_locale'],
            'reels'                          => ['idx_reels_status_id'],
            'reel_reports'                   => ['idx_reel_reports_reel', 'idx_reel_reports_user_reel'],
            'reel_likes'                     => ['idx_reel_likes_reel_type', 'idx_reel_likes_user_reel_type'],
            'reel_views'                     => ['idx_reel_views_reel'],
            'reel_comments'                  => ['idx_reel_comments_reel'],
            'reel_comment_reports'           => ['idx_reel_crpt_comment', 'idx_reel_crpt_user_comment'],
            'dua_subcategory_favourites'     => ['idx_dua_fav_user_sub', 'idx_dua_fav_user_cat'],
        ];

        foreach ($drops as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as $index) {
                    try {
                        $blueprint->dropIndex($index);
                    } catch (\Throwable) {
                        // index may not exist
                    }
                }
            });
        }
    }

    /**
     * Check whether an index already exists so we can run this migration
     * multiple times without error (idempotent).
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = \Illuminate\Support\Facades\DB::select(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
            [$indexName]
        );
        return count($indexes) > 0;
    }
};
