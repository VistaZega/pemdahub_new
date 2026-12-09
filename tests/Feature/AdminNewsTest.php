<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
