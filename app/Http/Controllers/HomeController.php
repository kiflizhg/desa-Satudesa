<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\DevelopmentProject;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\News;
use App\Models\PublicService;
use App\Models\UmkmBusiness;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->hasRole('warga') && $request->user()->verification_status !== 'approved') {
                return redirect()->route('accounts.status');
            }

            return redirect()->route('dashboard');
        }

        return $this->publicSite();
    }

    public function publicSite(): View
    {
        $announcements = Announcement::query()->with('media')->where('is_published', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->latest('starts_at')->limit(3)->get()
            ->each(fn (Announcement $item) => $item->setAttribute('published_at', $item->starts_at ?? $item->created_at));

        return view('home', [
            'siteSettings' => SiteContent::settings(),
            'profile' => VillageProfile::query()->first(),
            'officials' => VillageOfficial::query()->where('is_public', true)->with(['user', 'department'])->orderBy('sort_order')->limit(4)->get(),
            'institutions' => Institution::query()->where('is_published', true)->latest('id')->limit(6)->get(),
            'news' => News::query()->with('media')->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->limit(3)->get(),
            'announcements' => $announcements,
            'agendas' => Event::query()->where('is_published', true)->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(3)->get(),
            'developments' => DevelopmentProject::query()->where('is_published', true)->latest('year')->latest('id')->limit(3)->get(),
            'services' => PublicService::query()->where('is_active', true)->orderBy('name')->limit(6)->get(),
            'businesses' => UmkmBusiness::query()->where('status', 'approved')->with(['category', 'cover', 'owner'])->latest('id')->limit(3)->get(),
            'galleries' => Gallery::query()->where('is_published', true)->with('media')->orderBy('sort_order')->limit(6)->get(),
        ]);
    }
}
