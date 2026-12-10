<?php

namespace Tests\Unit;

use App\Services\UploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['filesystems.default' => 'public']);
    }

    public function test_upload_stores_file_in_folder_with_prefix(): void
    {
        $path = UploadService::upload(UploadedFile::fake()->image('photo.JPG'), 'profiles', 'admin');

        $this->assertStringStartsWith('profiles/admin_', $path);
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_attachment_keeps_metadata(): void
    {
        $file = UploadedFile::fake()->create('Mon Devoir Final.pdf', 20);

        $res = UploadService::uploadAttachment($file, 'works', 'work');

        $this->assertSame('Mon Devoir Final.pdf', $res['original_name']);
        $this->assertSame('pdf', $res['ext']);
        $this->assertStringContainsString('mon-devoir-final', $res['path']);
        Storage::disk('public')->assertExists($res['path']);
    }

    public function test_delete_removes_file_and_ignores_empty_path(): void
    {
        $path = UploadService::upload(UploadedFile::fake()->image('a.png'), 'profiles');

        UploadService::delete($path);
        UploadService::delete(null);

        Storage::disk('public')->assertMissing($path);
    }

    public function test_url_returns_fallback_full_url_or_disk_url(): void
    {
        $this->assertSame('http://x/f.png', UploadService::url(null, 'http://x/f.png'));
        $this->assertStringContainsString('upload/default.jpg', UploadService::url(null));
        $this->assertSame('https://cdn/a.jpg', UploadService::url('https://cdn/a.jpg'));
        $this->assertStringEndsWith('profiles/a.jpg', UploadService::url('profiles/a.jpg'));
    }
}
