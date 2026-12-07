<?php

namespace Tests\Feature;

use App\Lib\VIDEOSTREAM;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\CreatesApplication;

class ReciterChapterLargeUploadTest extends TestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'translatable.locales' => ['en'],
            'app.cdn_url' => 'data://text/plain,',
        ]);
        $this->withoutMiddleware();

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->boolean('for_kids')->default(false);
        });
        Schema::create('chapter_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('chapter_id');
            $table->string('locale');
            $table->string('title');
        });
        Schema::create('reciter_chapters', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('chapter_id');
            $table->unsignedInteger('reciter_id');
            $table->string('file');
            $table->string('type');
            $table->string('file_duration');
            $table->boolean('status');
            $table->string('en_lyrics')->nullable();
            $table->text('en_lyrics_time')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->boolean('notification_permissions')->default(true);
        });
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('device_type');
            $table->string('device_id')->nullable();
        });

        DB::table('chapters')->insert(['id' => 1, 'for_kids' => false]);
    }

    public function test_create_accepts_a_file_larger_than_200_mb(): void
    {
        Storage::shouldReceive('put')->twice()->andReturn('verses/new.wav', 'lyrics/test.lrc');

        $response = $this->post(route('admin.reciter_chapter.store'), $this->upload() + [
            'en_lyrics' => UploadedFile::fake()->createWithContent('lyrics.lrc', '[00:01]Verse'),
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reciter_chapters', ['file' => 'verses/new.wav', 'type' => 'audio']);
    }

    public function test_update_accepts_a_file_larger_than_200_mb(): void
    {
        $this->insertChapter();
        Storage::shouldReceive('put')->once()->andReturn('verses/new.wav');

        $response = $this->put(route('admin.reciter_chapter.update', encrypt(1)), $this->upload());

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reciter_chapters', ['id' => 1, 'file' => 'verses/new.wav', 'type' => 'audio']);
    }

    public function test_failed_upload_does_not_replace_existing_file(): void
    {
        $this->insertChapter();
        Storage::shouldReceive('put')->once()->andReturn(false);

        $response = $this->put(route('admin.reciter_chapter.update', encrypt(1)), $this->upload());

        $response->assertSessionHasErrors('file');
        $this->assertDatabaseHas('reciter_chapters', ['id' => 1, 'file' => 'verses/original.wav']);
    }

    public function test_converted_audio_is_uploaded_as_a_stream(): void
    {
        $directory = 'reciter-upload-test-' . bin2hex(random_bytes(8));
        $outputDirectory = base_path('storage/app/public/' . $directory);
        $script = tempnam(sys_get_temp_dir(), 'audio-test-');
        mkdir($outputDirectory);
        file_put_contents($script, '<?php file_put_contents(end($argv), "audio");');

        try {
            config(['filesystems.default' => 's3']);
            Storage::shouldReceive('put')->once()->withArgs(function ($path, $stream) use ($directory) {
                return $path === $directory . '/chapter.wav.wav'
                    && is_resource($stream)
                    && stream_get_contents($stream) === 'audio';
            })->andReturn(true);

            $video = new VIDEOSTREAM();
            $video->ffmpeg_path = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);

            $this->assertTrue($video->convertMp3ToWav($directory . '/chapter.wav'));
            $this->assertFileDoesNotExist($outputDirectory . DIRECTORY_SEPARATOR . 'chapter.wav');
        } finally {
            if (is_file($outputDirectory . DIRECTORY_SEPARATOR . 'chapter.wav')) {
                unlink($outputDirectory . DIRECTORY_SEPARATOR . 'chapter.wav');
            }
            rmdir($outputDirectory);
            unlink($script);
        }
    }

    private function upload(): array
    {
        return [
            'chapter_id' => 1,
            'reciter_id' => 1,
            'file' => UploadedFile::fake()->create('chapter.wav', 201 * 1024, 'audio/wav'),
        ];
    }

    private function insertChapter(): void
    {
        DB::table('reciter_chapters')->insert([
            'id' => 1,
            'chapter_id' => 1,
            'reciter_id' => 1,
            'file' => 'verses/original.wav',
            'type' => 'audio',
            'file_duration' => '0',
            'status' => true,
        ]);
    }
}
