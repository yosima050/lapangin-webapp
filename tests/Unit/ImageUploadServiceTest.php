<?php

namespace Tests\Unit;

use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_jpg_upload_is_converted_to_webp_and_resized(): void
    {
        Storage::fake('public');

        $service = new ImageUploadService();
        $file = UploadedFile::fake()->image('court.jpg', 1600, 900);

        $path = $service->storeAsWebp($file, 'lapangan', maxWidth: 1280, quality: 82);

        $this->assertStringStartsWith('lapangan/', $path);
        $this->assertStringEndsWith('.webp', $path);
        $this->assertTrue(Storage::disk('public')->exists($path));

        $binary = Storage::disk('public')->get($path);
        $info = getimagesizefromstring($binary);

        $this->assertIsArray($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(1280, $info[0]);
        $this->assertSame(720, $info[1]);
    }

    public function test_png_upload_is_converted_to_webp_without_upscaling(): void
    {
        Storage::fake('public');

        $service = new ImageUploadService();
        $file = UploadedFile::fake()->image('racket.png', 500, 500);

        $path = $service->storeAsWebp($file, 'perlengkapan', maxWidth: 800, quality: 82);

        $this->assertStringEndsWith('.webp', $path);
        $this->assertTrue(Storage::disk('public')->exists($path));

        $binary = Storage::disk('public')->get($path);
        $info = getimagesizefromstring($binary);

        $this->assertIsArray($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(500, $info[0]);
        $this->assertSame(500, $info[1]);
    }

    public function test_delete_removes_local_file_and_ignores_external_urls(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('lapangan/sample.webp', 'dummy');

        $service = new ImageUploadService();
        $service->delete('https://images.unsplash.com/photo-123');
        $service->delete('lapangan/sample.webp');

        $this->assertFalse(Storage::disk('public')->exists('lapangan/sample.webp'));
    }
}
