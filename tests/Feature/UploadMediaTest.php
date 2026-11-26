<?php

namespace Tests\Feature;

use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadMediaTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = CatalogSeeder::class;

    private string $from = 'storage/framework/testing/media-src';

    private int $urlStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(base_path($this->from));
        File::ensureDirectoryExists(base_path("{$this->from}/uf"));
        File::put(base_path("{$this->from}/uf/campus-0.jpg"), 'jpeg bytes');
        File::put(base_path("{$this->from}/uf/notes.txt"), 'not a photo');
        config(['filesystems.disks.s3.bucket' => 'test-bucket', 'filesystems.disks.s3.key' => 'test-key']);
        Storage::fake('s3');
        Http::fake(['media.example.test/*' => fn () => Http::response('', $this->urlStatus)]);
        // only one photo row, so the check has one file to find
        DB::table('college_media')->where('path', '!=', 'media/uf/campus-0.jpg')->delete();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path($this->from));
        parent::tearDown();
    }

    public function test_it_uploads_once_and_checks_the_rows(): void
    {
        $this->assertSame(1, DB::table('college_media')->count());

        $this->artisan('app:upload-media', ['--from' => $this->from])
            ->expectsOutputToContain('uploaded media/uf/campus-0.jpg')
            ->expectsOutputToContain('1 of 1 photo rows have their file.')
            ->expectsOutputToContain('Public URL works: https://media.example.test/media/uf/campus-0.jpg')
            ->assertSuccessful();
        Storage::disk('s3')->assertExists('media/uf/campus-0.jpg');
        Storage::disk('s3')->assertMissing('media/uf/notes.txt');

        $this->artisan('app:upload-media', ['--from' => $this->from])
            ->expectsOutputToContain('Uploaded: 0. Already there: 1. Failed: 0.')
            ->assertSuccessful();
    }

    public function test_it_fails_when_a_row_has_no_file_or_the_url_is_private(): void
    {
        DB::table('college_media')->insert(['college_id' => 'uf', 'kind' => 'campus', 'disk' => 's3', 'path' => 'media/uf/gone.jpg', 'position' => 9]);
        $this->artisan('app:upload-media', ['--from' => $this->from])
            ->expectsOutputToContain('No file for photo row: media/uf/gone.jpg')
            ->assertFailed();

        $this->urlStatus = 403;
        DB::table('college_media')->where('path', 'media/uf/gone.jpg')->delete();
        $this->artisan('app:upload-media', ['--from' => $this->from])
            ->expectsOutputToContain('Public URL failed (403)')
            ->assertFailed();
    }

    public function test_it_needs_a_bucket(): void
    {
        config(['filesystems.disks.s3.bucket' => null]);
        $this->artisan('app:upload-media')->expectsOutputToContain('Set AWS_ACCESS_KEY_ID')->assertFailed();
    }
}
