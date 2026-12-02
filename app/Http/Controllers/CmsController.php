<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCmsSectionRequest;
use App\Http\Requests\UpdateSiteSettingsRequest;
use App\Models\Announcement;
use App\Models\CmsPage;
use App\Models\CmsSection;
use App\Models\Media;
use App\Models\News;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\PortalNotice;
use App\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);

        return view('cms.index', [
            'pages' => CmsPage::query()->withCount('sections')->orderBy('title')->paginate(20),
            'news' => News::query()->with('media')->latest('updated_at')->limit(10)->get(),
            'announcements' => Announcement::query()->with('media')->latest('updated_at')->limit(10)->get(),
            'settings' => SiteContent::settings(),
            'media' => Media::query()->latest('id')->paginate(12, ['*'], 'media'),
        ]);
    }

    public function storePage(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:cms_pages,slug'],
            'template' => ['required', 'string', 'max:80'],
            'is_published' => ['required', 'boolean'],
        ]);
        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['title']);
        $page = CmsPage::query()->create($data);

        return redirect()->route('cms.pages.edit', $page)->with('success', 'Halaman CMS dibuat. Tambahkan section untuk mengelola seluruh teks dan gambar halaman.');
    }

    public function editPage(Request $request, CmsPage $page): View
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);

        return view('cms.pages.edit', ['page' => $page->load('sections.media'), 'media' => Media::query()->latest('id')->limit(100)->get()]);
    }

    public function storeSection(UpdateCmsSectionRequest $request, CmsPage $page): RedirectResponse
    {
        $page->sections()->create($request->validated());

        return back()->with('success', 'Section ditambahkan.');
    }

    public function updateSection(UpdateCmsSectionRequest $request, CmsPage $page, CmsSection $section): RedirectResponse
    {
        abort_unless($section->page_id === $page->id, 404);
        $section->update($request->validated());

        return back()->with('success', 'Konten section diperbarui.');
    }

    public function deleteSection(Request $request, CmsPage $page, CmsSection $section): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage') && $section->page_id === $page->id, 404);
        $section->delete();

        return back()->with('success', 'Section dihapus.');
    }

    public function storeNews(Request $request): RedirectResponse
    {
        return $this->saveNews($request, new News);
    }

    public function updateNews(Request $request, News $news): RedirectResponse
    {
        return $this->saveNews($request, $news);
    }

    public function deleteNews(Request $request, News $news): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $news->delete();

        return back()->with('success', 'Berita dihapus dari situs.');
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        return $this->saveAnnouncement($request, new Announcement);
    }

    public function updateAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        return $this->saveAnnouncement($request, $announcement);
    }

    public function deleteAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $announcement->delete();

        return back()->with('success', 'Pengumuman dihapus dari situs.');
    }

    public function updateSettings(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $settings = $request->validated('settings');
        DB::transaction(function () use ($settings): void {
            foreach ($settings as $key => $value) {
                SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'text']);
            }
        });

        return back()->with('success', 'Pengaturan situs diperbarui.');
    }

    public function uploadMedia(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,svg', 'max:10240', Rule::when($request->filled('setting_key'), ['image', 'mimes:jpg,jpeg,png,webp'])],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'collection' => ['required', 'string', 'max:80'],
            'setting_key' => ['nullable', 'string', Rule::in(array_keys(array_filter(SiteContent::fields(), fn (array $field): bool => $field['type'] === 'image')))],
        ]);
        $file = $request->file('file');
        $path = $file->store('cms', 'public');
        Media::query()->create([
            'uploaded_by' => $request->user()->id,
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'alt_text' => $data['alt_text'] ?? null,
            'collection' => $data['collection'],
        ]);
        if (filled($data['setting_key'] ?? null)) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $data['setting_key']],
                ['value' => $path, 'type' => 'image'],
            );
        }

        return back()->with('success', 'Media tersimpan.');
    }

    public function deleteMedia(Request $request, Media $media): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        if (! $media->cmsSections()->exists() && ! $media->villageProfiles()->exists() && ! $media->news()->exists() && ! $media->announcements()->exists() && ! $media->galleries()->exists()
            && ! SiteSetting::query()->where('value', $media->path)->exists()) {
            Storage::disk($media->disk)->delete($media->path);
            $media->delete();
        }

        return back()->with('success', 'Media dihapus jika tidak sedang digunakan.');
    }

    private function saveNews(Request $request, News $news): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:50000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_alt_text' => ['nullable', 'string', 'max:255'],
            'is_published' => ['required', 'boolean'],
        ], [
            'cover.image' => 'Berkas sampul harus berupa gambar.',
            'cover.mimes' => 'Gunakan gambar JPG, PNG, atau WebP.',
            'cover.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $wasPublished = $news->published_at !== null;
        $coverPath = $request->file('cover')?->store('cms/news', 'public');

        try {
            DB::transaction(function () use ($request, $news, $data, $coverPath): void {
                if ($coverPath !== null && $request->file('cover') !== null) {
                    $media = Media::query()->create([
                        'uploaded_by' => $request->user()->id,
                        'disk' => 'public',
                        'path' => $coverPath,
                        'original_name' => $request->file('cover')->getClientOriginalName(),
                        'mime_type' => $request->file('cover')->getMimeType() ?: 'image/jpeg',
                        'size_bytes' => $request->file('cover')->getSize(),
                        'alt_text' => $data['cover_alt_text'] ?? null,
                        'collection' => 'news',
                    ]);
                    $news->media_id = $media->id;
                }

                $news->author_id ??= $request->user()->id;
                $news->title = $data['title'];
                $news->slug = $this->uniqueSlug($data['title'], 'news', $news->getKey());
                $news->excerpt = $data['excerpt'] ?? null;
                $news->body = $data['body'];
                $news->published_at = $request->boolean('is_published') ? ($news->published_at ?? now()) : null;
                $news->save();
            });
        } catch (\Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        if (! $wasPublished && $news->published_at !== null) {
            $this->notifyResidents('Berita baru: '.$news->title, route('public.show', ['berita', $news->id]));
        }

        return back()->with('success', $news->wasRecentlyCreated ? 'Berita berhasil dibuat.' : 'Berita berhasil diperbarui.');
    }

    private function saveAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('cms.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:50000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_alt_text' => ['nullable', 'string', 'max:255'],
            'is_published' => ['required', 'boolean'],
        ], [
            'cover.image' => 'Berkas sampul harus berupa gambar.',
            'cover.mimes' => 'Gunakan gambar JPG, PNG, atau WebP.',
            'cover.max' => 'Ukuran gambar maksimal 5 MB.',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $wasPublished = $announcement->is_published;
        $coverPath = $request->file('cover')?->store('cms/announcements', 'public');

        try {
            DB::transaction(function () use ($request, $announcement, $data, $coverPath): void {
                if ($coverPath !== null && $request->file('cover') !== null) {
                    $media = Media::query()->create([
                        'uploaded_by' => $request->user()->id,
                        'disk' => 'public',
                        'path' => $coverPath,
                        'original_name' => $request->file('cover')->getClientOriginalName(),
                        'mime_type' => $request->file('cover')->getMimeType() ?: 'image/jpeg',
                        'size_bytes' => $request->file('cover')->getSize(),
                        'alt_text' => $data['cover_alt_text'] ?? null,
                        'collection' => 'announcements',
                    ]);
                    $announcement->media_id = $media->id;
                }

                $announcement->title = $data['title'];
                $announcement->slug = $this->uniqueSlug($data['title'], 'announcements', $announcement->getKey());
                $announcement->body = $data['body'];
                $announcement->starts_at = $data['starts_at'] ?? null;
                $announcement->ends_at = $data['ends_at'] ?? null;
                $announcement->is_published = $request->boolean('is_published');
                $announcement->save();
            });
        } catch (\Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        if (! $wasPublished && $announcement->is_published
            && ($announcement->starts_at === null || $announcement->starts_at->isPast())) {
            $this->notifyResidents('Pengumuman baru: '.$announcement->title, route('public.show', ['pengumuman', $announcement->id]));
        }

        return back()->with('success', $announcement->wasRecentlyCreated ? 'Pengumuman berhasil dibuat.' : 'Pengumuman berhasil diperbarui.');
    }

    private function uniqueSlug(string $title, string $table, ?int $exceptId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'informasi';
        $slug = $baseSlug;
        $suffix = 2;

        while (DB::table($table)->where('slug', $slug)->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function notifyResidents(string $message, string $url): void
    {
        User::query()->where('account_status', 'active')->where('verification_status', 'approved')
            ->whereHas('roles', fn ($query) => $query->where('roles.slug', 'warga'))
            ->get()->each(fn (User $resident): mixed => $resident->notify(new PortalNotice($message, $url)));
    }
}
