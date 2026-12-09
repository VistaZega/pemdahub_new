<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_filter_and_update_news_with_motivasi_category(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin_sekolah',
            'must_change_password' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Konser Nada Maha Karya',
            'excerpt' => 'Penampilan Choirs SMAS Pembda 1',
            'content' => 'Kegiatan penampilan choirs di Lapangan Merdeka Kota Gunungsitoli.',
            'category' => 'motivasi',
            'gradient_from' => '#2563eb',
            'gradient_to' => '#60a5fa',
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', [
            'title' => 'Konser Nada Maha Karya',
            'category' => 'motivasi',
            'is_published' => 1,
        ]);

        $news = News::where('title', 'Konser Nada Maha Karya')->firstOrFail();
        $this->assertSame('Motivasi & Literasi', $news->category_label);
        $this->assertSame('rose', $news->category_color);

        // Pastikan halaman index & filter kategori motivasi berjalan baik
        $this->actingAs($admin)
            ->get(route('admin.news.index', ['category' => 'motivasi']))
            ->assertStatus(200)
            ->assertSee('Konser Nada Maha Karya')
            ->assertSee('Motivasi &amp; Literasi', false);

        // Pastikan update ke kategori motivasi berhasil (PreserveFilters mempertahankan query ?category=motivasi)
        $this->actingAs($admin)
            ->put(route('admin.news.update', $news), [
                'title' => 'Konser Nada Maha Karya (Update)',
                'excerpt' => 'Penampilan Choirs',
                'content' => 'Konten diperbarui.',
                'category' => 'motivasi',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.news.index', ['category' => 'motivasi']));

        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'title' => 'Konser Nada Maha Karya (Update)',
            'category' => 'motivasi',
        ]);
    }

    public function test_admin_can_upload_mp4_video_and_public_news_page_renders_video(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin_sekolah',
            'must_change_password' => false,
        ]);

        $imgFile = UploadedFile::fake()->image('poster-konser.jpg', 800, 600);
        $mp4File = UploadedFile::fake()->create('konser-pembda.mp4', 1024, 'video/mp4');

        $this->actingAs($admin)
            ->post(route('admin.news.store'), [
                'title' => 'Liputan Video Konser Nada Maha Karya',
                'excerpt' => 'Cuplikan konser siswa SMAS Pembda 1',
                'content' => 'Dokumentasi video kegiatan konser.',
                'category' => 'kegiatan',
                'image' => $imgFile,
                'video' => $mp4File,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.news.index'));

        $news = News::where('title', 'Liputan Video Konser Nada Maha Karya')->firstOrFail();
        $this->assertNotNull($news->image);
        $this->assertNotNull($news->video);
        Storage::disk('public')->assertExists($news->image);
        Storage::disk('public')->assertExists($news->video);
        $this->assertStringContainsString('/storage/' . $news->image, $news->image_url);
        $this->assertStringContainsString('/storage/' . $news->video, $news->video_url);

        // Pastikan halaman detail berita publik menampilkan GAMBAR sekaligus VIDEO MP4
        $this->get(route('public.news.show', $news->slug))
            ->assertStatus(200)
            ->assertSee('<img src="' . $news->image_url . '"', false)
            ->assertSee('<video', false)
            ->assertSee($news->video_url, false);

        // Pastikan halaman beranda memuat GAMBAR sekaligus VIDEO MP4
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee($news->image_url, false)
            ->assertSee('<video', false)
            ->assertSee($news->video_url, false)
            ->assertSee('VIDEO MP4', false);

        // Hapus video saat update dan pastikan file lama terhapus
        $oldVideoPath = $news->video;
        $this->actingAs($admin)
            ->put(route('admin.news.update', $news), [
                'title' => 'Liputan Video Konser Nada Maha Karya',
                'excerpt' => 'Cuplikan konser siswa SMAS Pembda 1',
                'content' => 'Dokumentasi diperbarui.',
                'category' => 'kegiatan',
                'remove_video' => '1',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertNull($news->video);
        Storage::disk('public')->assertMissing($oldVideoPath);

        // Pastikan simpan URL video eksternal lalu hapus berita tidak error
        $this->actingAs($admin)
            ->put(route('admin.news.update', $news), [
                'title' => 'Liputan Video Konser Nada Maha Karya',
                'category' => 'kegiatan',
                'video_url' => 'https://cdn.example.com/konser.mp4',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertSame('https://cdn.example.com/konser.mp4', $news->video_url);

        $this->actingAs($admin)
            ->delete(route('admin.news.destroy', $news))
            ->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseMissing('news', ['id' => $news->id]);
    }
}
