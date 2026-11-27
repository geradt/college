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
        $this->artisan('app:upload-media')->expectsOutputToContain('pass --bucket, --endpoint, --key and --url')->assertFailed();
    }

    public function test_it_reads_the_bucket_from_laravel_cloud_disk_config(): void
    {
        Storage::fake('media');
        $json = json_encode([[
            'disk' => 'media', 'bucket' => 'photos', 'endpoint' => 'https://abc.r2.cloudflarestorage.com',
            'url' => 'https://media.example.test', 'access_key_id' => 'id', 'access_key_secret' => 'shh', 'is_default' => true,
        ]]);
        putenv("LARAVEL_CLOUD_DISK_CONFIG={$json}");
        $_ENV['LARAVEL_CLOUD_DISK_CONFIG'] = $_SERVER['LARAVEL_CLOUD_DISK_CONFIG'] = $json;

        try {
            $this->artisan('app:upload-media', ['--from' => $this->from])
                ->expectsOutputToContain('Uploading to the media disk.')
                ->expectsOutputToContain('Public URL works: https://media.example.test/media/uf/campus-0.jpg')
                ->assertSuccessful();
            Storage::disk('media')->assertExists('media/uf/campus-0.jpg');
            $this->assertSame('photos', config('filesystems.disks.media.bucket'));

            $this->artisan('app:upload-media', ['--from' => $this->from, '--disk' => 'other'])
                ->expectsOutputToContain('has no disk called other')->assertFailed();
        } finally {
            putenv('LARAVEL_CLOUD_DISK_CONFIG=');
            $_ENV['LARAVEL_CLOUD_DISK_CONFIG'] = $_SERVER['LARAVEL_CLOUD_DISK_CONFIG'] = '';
        }
    }

    public function test_it_uploads_to_a_cloud_bucket_from_its_access_key(): void
    {
        Storage::fake('cloud-bucket');

        $this->artisan('app:upload-media', [
            '--from' => $this->from, '--bucket' => 'photos', '--endpoint' => 'https://abc.r2.cloudflarestorage.com',
            '--key' => 'key-id', '--url' => 'https://media.example.test',
        ])
            ->expectsQuestion('Access key secret', 'shh')
            ->expectsOutputToContain('Uploading to the cloud-bucket disk.')
            ->expectsOutputToContain('Public URL works: https://media.example.test/media/uf/campus-0.jpg')
            ->assertSuccessful();
        Storage::disk('cloud-bucket')->assertExists('media/uf/campus-0.jpg');

        // the same settings Laravel uses on Cloud from LARAVEL_CLOUD_DISK_CONFIG
        $this->assertSame(['auto', false, 'shh'], [
            config('filesystems.disks.cloud-bucket.region'),
            config('filesystems.disks.cloud-bucket.use_path_style_endpoint'),
            config('filesystems.disks.cloud-bucket.secret'),
        ]);

        $this->artisan('app:upload-media', ['--bucket' => 'photos'])->expectsOutputToContain('Also pass --endpoint')->assertFailed();
    }
}
