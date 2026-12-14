<?php

namespace App\Console\Commands;

use App\Models\LearnupCategory;
use App\Models\LearnupWord;
use App\Models\LearnKoreanIosWord;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Mirror the LearnUp with AI module data into the Learn-Korean-iOS tables
 * (learn_korean_ios_categories / learn_korean_ios_words) 1:1, and copy the
 * whole upload tree from uploads/learnup_with_ai into uploads/Learn-Korean-iOS.
 * Source (LearnUp) is never modified.
 */
class CopyLearnupToKorean extends Command
{
    protected $signature = 'korean:copy-from-learnup {--force : Run without the confirmation prompt}';

    protected $description = 'Copy all LearnUp data + files into the Learn-Korean-iOS tables and uploads/Learn-Korean-iOS folder';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('This REPLACES all Learn-Korean-iOS data with an exact copy of LearnUp. Continue?')) {
            $this->warn('Aborted.');
            return self::SUCCESS;
        }

        // ── Clear target (source untouched) ──
        DB::table('learn_korean_ios_words')->delete();
        DB::table('learn_korean_ios_categories')->delete();
        File::deleteDirectory(public_path('uploads/Learn-Korean-iOS'));

        // ── Copy the whole upload tree (same <slug>/{videos,thumbnails,category} layout) ──
        $src = public_path('uploads/learnup_with_ai');
        if (File::isDirectory($src)) {
            File::copyDirectory($src, public_path('uploads/Learn-Korean-iOS'));
        }

        // ── Categories (same id, same values) ──
        $cat = 0;
        foreach (LearnupCategory::orderBy('id')->get() as $c) {
            DB::table('learn_korean_ios_categories')->insert([
                'id'          => $c->id,
                'name'        => $c->name,
                'image_path'  => $c->image_path,
                'is_active'   => $c->is_active ? 1 : 0,
                'order_index' => (int) $c->order_index,
                'created_at'  => $c->created_at,
                'updated_at'  => $c->updated_at,
            ]);
            $cat++;
        }

        // ── Words (same id, same category_id, same values) ──
        $word = 0;
        foreach (LearnupWord::orderBy('id')->get() as $v) {
            DB::table('learn_korean_ios_words')->insert([
                'id'             => $v->id,
                'category_id'    => $v->category_id,
                'title'          => $v->title,
                'episode_no'     => $v->episode_no,
                'video_path'     => $v->video_path,
                'video_name'     => $v->video_name,
                'thumbnail_path' => $v->thumbnail_path,
                'json_data'      => $v->json_data,
                'is_visible'     => $v->is_visible ? 1 : 0,
                'order_index'    => (int) $v->order_index,
                'created_at'     => $v->created_at,
                'updated_at'     => $v->updated_at,
            ]);
            $word++;
        }

        LearnKoreanIosWord::clearCategorySlugCache();

        $files = File::isDirectory(public_path('uploads/Learn-Korean-iOS'))
            ? count(File::allFiles(public_path('uploads/Learn-Korean-iOS')))
            : 0;

        $this->info("Copied categories: {$cat}, words: {$word}, files in uploads/Learn-Korean-iOS: {$files}");

        return self::SUCCESS;
    }
}
