<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\CreatesApplication;

class AthkarSubcategoryAudioUpdateTest extends TestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'translatable.locales' => ['en'],
        ]);
        $this->withoutMiddleware();

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('athkar_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('tenant_id');
            $table->boolean('for_kids')->default(false);
        });
        Schema::create('athkar_subcategories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('tenant_id');
            $table->unsignedInteger('athkar_category_id');
            $table->string('audio')->nullable();
            $table->string('type');
            $table->string('duration');
            $table->integer('reciter_id')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
        Schema::create('athkar_subcategory_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('athkar_subcategory_id');
            $table->string('locale');
            $table->string('title');
            $table->text('description');
            $table->unique(['athkar_subcategory_id', 'locale']);
        });

        DB::table('tenants')->insert(['id' => 1]);
        DB::table('athkar_categories')->insert(['id' => 1, 'tenant_id' => 1]);
        DB::table('athkar_subcategories')->insert([
            'id' => 1,
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'audio' => 'athkar_subcategory/original.wav',
            'type' => 'audio',
            'duration' => '5',
        ]);
        DB::table('athkar_subcategory_translations')->insert([
            'athkar_subcategory_id' => 1,
            'locale' => 'en',
            'title' => 'Title',
            'description' => 'Description',
        ]);
    }

    public function test_subcategory_audio_can_be_replaced(): void
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'athkar-audio-test-' . bin2hex(random_bytes(12));
        $disk = Storage::build(['driver' => 'local', 'root' => $root, 'throw' => true]);
        Storage::set('athkar-audio-test', $disk);
        config(['filesystems.default' => 'athkar-audio-test']);

        try {
            $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
                'tenant_id' => 1,
                'athkar_category_id' => 1,
                'en' => ['title' => 'Title', 'description' => 'Description'],
                'audio' => UploadedFile::fake()->create('replacement.wav', 1, 'audio/wav'),
            ]);

            $response->assertRedirect();
            $response->assertSessionHasNoErrors();
            $path = DB::table('athkar_subcategories')->value('audio');
            $this->assertNotSame('athkar_subcategory/original.wav', $path);
            $this->assertTrue($disk->exists($path));
        } finally {
            $disk->deleteDirectory('athkar_subcategory');
            if (is_dir($root)) {
                rmdir($root);
            }
        }
    }

    public function test_updating_without_a_new_file_preserves_existing_audio(): void
    {
        $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'en' => ['title' => 'Title', 'description' => 'Description'],
            'audio' => null,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame('athkar_subcategory/original.wav', DB::table('athkar_subcategories')->value('audio'));
    }

    public function test_audio_with_an_unusual_filename_is_not_silently_ignored(): void
    {
        Storage::shouldReceive('put')->once()->andReturn('athkar_subcategory/replacement.wav');

        $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'en' => ['title' => 'Title', 'description' => 'Description'],
            'audio' => UploadedFile::fake()->create('replacement.audio', 1, 'audio/wav'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame('athkar_subcategory/replacement.wav', DB::table('athkar_subcategories')->value('audio'));
    }

    public function test_failed_upload_preserves_original_audio_and_reports_error(): void
    {
        Storage::shouldReceive('put')->once()->andReturn(false);

        $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'en' => ['title' => 'Title', 'description' => 'Description'],
            'audio' => UploadedFile::fake()->create('replacement.wav', 1, 'audio/wav'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('audio');
        $this->assertSame('athkar_subcategory/original.wav', DB::table('athkar_subcategories')->value('audio'));
    }

    public function test_invalid_replacement_does_not_change_audio(): void
    {
        Storage::shouldReceive('put')->never();

        $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'en' => ['title' => 'Title', 'description' => 'Description'],
            'audio' => UploadedFile::fake()->create('replacement.txt', 1, 'text/plain'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('audio');
        $this->assertSame('athkar_subcategory/original.wav', DB::table('athkar_subcategories')->value('audio'));
    }

    public function test_children_subcategory_can_replace_audio_with_video(): void
    {
        DB::table('athkar_categories')->where('id', 1)->update(['for_kids' => true]);
        Storage::shouldReceive('put')->once()->andReturn('athkar_subcategory/replacement.mp4');

        $response = $this->put(route('admin.athkar_subcategory.update', encrypt(1)), [
            'tenant_id' => 1,
            'athkar_category_id' => 1,
            'en' => ['title' => 'Title', 'description' => 'Description'],
            'audio' => UploadedFile::fake()->create('replacement.mp4', 1, 'video/mp4'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('athkar_subcategories', [
            'id' => 1,
            'audio' => 'athkar_subcategory/replacement.mp4',
            'type' => 'video',
        ]);
    }
}
