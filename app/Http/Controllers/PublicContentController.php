<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CmsPage;
use App\Models\DevelopmentProject;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\News;
use App\Models\PublicService;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicContentController extends Controller
{
    /** @var array<string, class-string<Model>> */
    private const SECTIONS = [
        'berita' => News::class,
        'pengumuman' => Announcement::class,
        'agenda' => Event::class,
        'pembangunan' => DevelopmentProject::class,
        'pelayanan' => PublicService::class,
        'lembaga' => Institution::class,
        'umkm' => UmkmBusiness::class,
        'produk' => UmkmProduct::class,
        'galeri' => Gallery::class,
        'pemerintah' => VillageOfficial::class,
        'struktur' => VillageOfficial::class,
    ];

    public function index(Request $request, string $section): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $model = self::SECTIONS[$section];
        $query = $model::query();
        if ($section === 'pemerintah' || $section === 'struktur') {
            $query->with('user');
        }
        if ($section === 'umkm') {
            $query->with(['category', 'owner', 'cover']);
        }
        if ($section === 'produk') {
            $query->with(['business.category', 'business.owner', 'category', 'media']);
        }
        if ($section === 'umkm') {
            $query->with('category')->withCount(['products' => fn ($productQuery) => $productQuery->where('status', 'published')]);
        }
        if ($section === 'galeri') {
            $query->with('media');
        }
        if (in_array($section, ['berita', 'pengumuman'], true)) {
            $query->with('media');
        }
        if ($section === 'pelayanan') {
            $query->with('department');
        }
        if (in_array($section, ['berita', 'pengumuman'], true)) {
            $query->with('media');
        }
        $this->applyPublicationScope($query, $section);

        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $searchColumn = in_array($section, ['berita', 'pengumuman', 'agenda', 'pembangunan', 'galeri', 'produk'], true) ? 'title' : 'name';
            $query->where(function ($searchQuery) use ($section, $searchColumn, $term): void {
                $searchQuery->where($searchColumn, 'like', '%'.$term.'%');
                if ($section === 'umkm') {
                    $searchQuery->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%'.$term.'%'));
                }
                if ($section === 'produk') {
                    $searchQuery->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhereHas('business', fn ($businessQuery) => $businessQuery->where('name', 'like', '%'.$term.'%')->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%'.$term.'%')));
                }
            });
        }

        $catalogCategories = match ($section) {
            'umkm' => UmkmCategory::query()->where('is_active', true)->whereHas('businesses', fn ($businessQuery) => $businessQuery->where('status', 'approved'))->orderBy('name')->get(),
            'produk' => UmkmProductCategory::query()->where('is_active', true)->whereHas('products', fn ($productQuery) => $productQuery->where('status', 'published')->whereHas('business', fn ($businessQuery) => $businessQuery->where('status', 'approved')))->orderBy('name')->get(),
            default => collect(),
        };
        if ($request->filled('category') && in_array($section, ['umkm', 'produk'], true)) {
            $categorySlug = $request->string('category')->toString();
            if ($section === 'umkm') {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $categorySlug)->where('is_active', true));
            } else {
                $query->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('slug', $categorySlug)->where('is_active', true));
            }
        }

        $page = $this->pageFor($section);
        $records = $query->latest()->paginate(12)->withQueryString();

        return view('public.cms', [
            'page' => $page,
            'section' => $section,
            'title' => $page?->title ?? Str::headline($section),
            'sections' => $page?->sections()->where('is_visible', true)->with('media')->orderBy('sort_order')->get() ?? collect(),
            'records' => $records,
            'catalogCategories' => $catalogCategories,
            'catalogStats' => in_array($section, ['umkm', 'produk'], true) ? [
                'businesses' => UmkmBusiness::query()->where('status', 'approved')->count(),
                'products' => UmkmProduct::query()->where('status', 'published')->whereHas('business', fn ($businessQuery) => $businessQuery->where('status', 'approved'))->count(),
            ] : [],
            'record' => null,
            'profile' => VillageProfile::query()->first(),
        ]);
    }

    public function show(string $section, int $record): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $model = self::SECTIONS[$section];
        $query = $model::query();
        if ($section === 'umkm') {
            $query->with(['category', 'cover', 'products' => fn ($productQuery) => $productQuery->where('status', 'published')->with(['category', 'media'])]);
        }
        if ($section === 'produk') {
            $query->with(['business.category', 'business.cover', 'category', 'media']);
        }
        if ($section === 'pelayanan') {
            $query->with('department');
        }
        $this->applyPublicationScope($query, $section);
        $item = $query->findOrFail($record);
        $page = $this->pageFor($section);

        return view('public.cms', [
            'page' => $page,
            'section' => $section,
            'title' => $item->title ?? $item->name,
            'sections' => collect(),
            'records' => collect(),
            'record' => $item,
            'profile' => VillageProfile::query()->first(),
        ]);
    }

    public function topic(string $topic): View
    {
        $page = $this->pageFor($topic === 'profil' ? 'profil' : $topic);

        return view('public.cms', [
            'page' => $page,
            'section' => $topic,
            'title' => $page?->title ?? match ($topic) {
                'profil' => 'Profil Desa Cipakat',
                'sejarah' => 'Sejarah Desa',
                'visi-misi' => 'Visi dan Misi',
                'wilayah' => 'Wilayah Desa',
                'galeri' => 'Galeri Desa',
                'aspirasi' => 'Aspirasi Warga',
                default => Str::headline($topic),
            },
            'sections' => $page?->sections()->where('is_visible', true)->with('media')->orderBy('sort_order')->get() ?? collect(),
            'records' => collect(),
            'record' => null,
            'profile' => VillageProfile::query()->first(),
        ]);
    }

    public function search(Request $request): View
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($data['q'] ?? '');
        $results = $term === '' ? collect() : News::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($query) => $query->where('title', 'like', '%'.$term.'%')->orWhere('body', 'like', '%'.$term.'%'))
            ->latest('published_at')->limit(30)->get();

        return view('public.cms', [
            'page' => null,
            'section' => 'berita',
            'title' => 'Hasil pencarian',
            'sections' => collect(),
            'records' => $results,
            'record' => null,
            'profile' => VillageProfile::query()->first(),
        ]);
    }

    private function pageFor(string $slug): ?CmsPage
    {
        return CmsPage::query()->where('slug', $slug)->where('is_published', true)->first();
    }

    private function applyPublicationScope($query, string $section): void
    {
        match ($section) {
            'berita' => $query->whereNotNull('published_at')->where('published_at', '<=', now()),
            'pengumuman' => $query->where('is_published', true)->where(fn ($builder) => $builder->whereNull('ends_at')->orWhere('ends_at', '>=', now())),
            'agenda' => $query->where('is_published', true),
            'pembangunan' => $query->where('is_published', true),
            'pelayanan' => $query->where('is_active', true)->whereHas('department', fn ($departmentQuery) => $departmentQuery->where('is_active', true)),
            'pemerintah', 'struktur' => $query->where('is_public', true),
            'lembaga' => $query->where('is_published', true),
            'umkm' => $query->where('status', 'approved')->whereHas('owner', fn ($ownerQuery) => $ownerQuery->where('account_status', 'active')),
            'produk' => $query->where('status', 'published')->whereHas('business', fn ($business) => $business->where('status', 'approved')),
            'galeri' => $query->where('is_published', true),
            default => null,
        };
    }
}
