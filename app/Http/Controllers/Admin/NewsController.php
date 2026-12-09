<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $query = News::with('author')->latest();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        if ($category = $request->get('category')) {
            $query->where('category', $category);
        }

        if ($request->get('status') === 'published') {
            $query->where('is_published', true);
        } elseif ($request->get('status') === 'draft') {
            $query->where('is_published', false);
        }

        $news = $query->paginate(10)->withQueryString();

        return view('admin.news.index', compact('news'));
    }

    public function create()
    {
        return view('admin.news.form', ['news' => new News()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateNews($request);
        $this->handleMediaUploads($request, $validated);

        $validated['author_id'] = auth()->id();
        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['is_published']) {
            $validated['published_at'] = now();
        }

        $this->applyCategoryDefaults($validated);

        News::create($validated);

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil ditambahkan!');
    }

    public function edit(News $news)
    {
        return view('admin.news.form', compact('news'));
    }

    public function update(Request $request, News $news)
    {
        $validated = $this->validateNews($request);
        $this->handleMediaUploads($request, $validated, $news);

        $validated['is_published'] = $request->boolean('is_published');

        if ($validated['is_published'] && !$news->published_at) {
            $validated['published_at'] = now();
        } elseif (!$validated['is_published']) {
            $validated['published_at'] = null;
        }

        $news->update($validated);

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil diperbarui!');
    }

    public function destroy(News $news)
    {
        $this->deleteLocalFile($news->image);
        $this->deleteLocalFile($news->video);

        $news->delete();

        return redirect()->route('admin.news.index')
            ->with('success', 'Berita berhasil dihapus!');
    }

    /**
     * Validasi input form berita (termasuk gambar dan video MP4).
     */
    private function validateNews(Request $request): array
    {
        return $request->validate([
            'title'         => 'required|string|max:255',
            'excerpt'       => 'nullable|string|max:500',
            'content'       => 'nullable|string',
            'category'      => 'required|in:prestasi,kegiatan,kerjasama,pengumuman,motivasi',
            'image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'video'         => 'nullable|file|mimes:mp4,m4v,webm,mov|max:102400',
            'video_url'     => 'nullable|url|max:500',
            'remove_image'  => 'nullable|boolean',
            'remove_video'  => 'nullable|boolean',
            'icon'          => 'nullable|string|max:100',
            'gradient_from' => 'nullable|string|max:20',
            'gradient_to'   => 'nullable|string|max:20',
            'is_published'  => 'boolean',
        ]);
    }

    /**
     * Proses upload/hapus media gambar dan video MP4 pada store & update.
     */
    private function handleMediaUploads(Request $request, array &$validated, ?News $news = null): void
    {
        unset($validated['video_url'], $validated['remove_image'], $validated['remove_video']);

        if ($request->hasFile('image')) {
            if ($news) {
                $this->deleteLocalFile($news->image);
            }
            $validated['image'] = $request->file('image')->store('news', 'public');
        } elseif ($news && $request->boolean('remove_image')) {
            $this->deleteLocalFile($news->image);
            $validated['image'] = null;
        }

        if ($request->hasFile('video')) {
            if ($news) {
                $this->deleteLocalFile($news->video);
            }
            $validated['video'] = $request->file('video')->store('news/videos', 'public');
        } elseif ($news && $request->boolean('remove_video')) {
            $this->deleteLocalFile($news->video);
            $validated['video'] = null;
        } elseif ($request->filled('video_url')) {
            $url = trim((string) $request->input('video_url'));
            if ($news && $news->video !== $url) {
                $this->deleteLocalFile($news->video);
            }
            $validated['video'] = $url;
        }
    }

    /**
     * Hapus file lokal di disk public (abaikan URL eksternal atau asset statis).
     */
    private function deleteLocalFile(?string $path): void
    {
        if (!$path || Str::startsWith($path, ['http://', 'https://', 'images/', 'videos/'])) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * Isi icon dan gradien default sesuai kategori bila kosong.
     */
    private function applyCategoryDefaults(array &$validated): void
    {
        if (empty($validated['icon'])) {
            $validated['icon'] = match ($validated['category']) {
                'prestasi'   => 'fa-solid fa-trophy',
                'kegiatan'   => 'fa-solid fa-users',
                'kerjasama'  => 'fa-solid fa-handshake',
                'pengumuman' => 'fa-solid fa-bullhorn',
                'motivasi'   => 'fa-solid fa-lightbulb',
                default      => 'fa-solid fa-newspaper',
            };
        }

        if (empty($validated['gradient_from'])) {
            $validated['gradient_from'] = match ($validated['category']) {
                'prestasi'   => '#2563eb',
                'kegiatan'   => '#059669',
                'kerjasama'  => '#d97706',
                'pengumuman' => '#7c3aed',
                'motivasi'   => '#e11d48',
                default      => '#2563eb',
            };
            $validated['gradient_to'] = match ($validated['category']) {
                'prestasi'   => '#60a5fa',
                'kegiatan'   => '#34d399',
                'kerjasama'  => '#fbbf24',
                'pengumuman' => '#a78bfa',
                'motivasi'   => '#fb7185',
                default      => '#60a5fa',
            };
        }
    }

    public function togglePublish(News $news)
    {
        $news->update([
            'is_published' => !$news->is_published,
            'published_at' => !$news->is_published ? now() : null,
        ]);

        $status = $news->is_published ? 'dipublikasikan' : 'dijadikan draft';
        return back()->with('success', "Berita berhasil {$status}!");
    }
}
