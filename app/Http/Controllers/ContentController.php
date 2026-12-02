<?php

namespace App\Http\Controllers;

use App\ContentCatalog;
use App\Models\Article;
use App\Models\Department;
use App\Models\Development;
use App\Models\Gallery;
use App\Models\Institution;
use App\Models\Product;
use App\Models\Umkm;
use App\Models\VillageOfficial;
use App\Notifications\StatusUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function overview(Request $request): View
    {
        abort_unless($request->user()->managesAccounts(), 403);

        return view('admin.content', ['modules' => array_filter(ContentCatalog::all(), fn (array $definition, string $section): bool => ContentCatalog::canManage($request->user(), $section), ARRAY_FILTER_USE_BOTH)]);
    }

    public function index(Request $request, string $section): View
    {
        abort_unless(ContentCatalog::canManage($request->user(), $section), 403);

        return view('content.index', ['section' => $section, 'definition' => ContentCatalog::get($section), 'records' => ContentCatalog::query($section, $request->user())->latest('id')->paginate(15)]);
    }

    public function create(Request $request, string $section): View
    {
        abort_unless(ContentCatalog::canManage($request->user(), $section), 403);
        abort_if($section === 'lembaga' && $request->user()->isInstitutionManager(), 403);
        abort_if($section === 'profil' && ContentCatalog::query($section)->exists(), 403);

        return view('content.form', ['section' => $section, 'definition' => ContentCatalog::get($section), 'record' => null, 'businesses' => $section === 'produk' ? Umkm::query()->where('status', 'approved')->orderBy('name')->get() : collect(), 'departments' => $section === 'pelayanan' ? Department::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get() : collect()]);
    }

    public function edit(Request $request, string $section, int $record): View
    {
        abort_unless(ContentCatalog::canManage($request->user(), $section), 403);

        return view('content.form', ['section' => $section, 'definition' => ContentCatalog::get($section), 'record' => ContentCatalog::query($section, $request->user())->findOrFail($record), 'businesses' => $section === 'produk' ? Umkm::query()->where('status', 'approved')->orderBy('name')->get() : collect(), 'departments' => $section === 'pelayanan' ? Department::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get() : collect()]);
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        abort_unless(ContentCatalog::canManage($request->user(), $section), 403);
        abort_if($section === 'lembaga' && $request->user()->isInstitutionManager(), 403);
        abort_if($section === 'profil' && ContentCatalog::query($section)->exists(), 403);
        $definition = ContentCatalog::get($section);
        $record = new $definition['model'];
        $this->save($request, $section, $record);
        $this->notifyBusinessOwnerOfPublicationChange($record, $section, false);

        return redirect()->route('content.index', $section)->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, string $section, int $record): RedirectResponse
    {
        abort_unless(ContentCatalog::canManage($request->user(), $section), 403);
        $model = ContentCatalog::query($section, $request->user())->findOrFail($record);
        $previousImagePath = $model->image_path ?? null;
        $wasPublic = $section === 'produk' ? (bool) $model->is_public : false;
        $this->save($request, $section, $model);
        $this->deleteUnusedPublicImage($previousImagePath);
        $this->notifyBusinessOwnerOfPublicationChange($model, $section, $wasPublic);

        return redirect()->route('content.index', $section)->with('success', 'Perubahan berhasil disimpan.');
    }

    public function destroy(Request $request, string $section, int $record): RedirectResponse
    {
        abort_unless($request->user()->managesAccounts() && ContentCatalog::canManage($request->user(), $section), 403);
        $model = ContentCatalog::query($section, $request->user())->findOrFail($record);
        $imagePath = $model->image_path;
        $model->delete();
        $this->deleteUnusedPublicImage($imagePath);

        return redirect()->route('content.index', $section)->with('success', 'Konten berhasil dihapus.');
    }

    private function deleteUnusedPublicImage(?string $path): void
    {
        if (! $path || str_starts_with($path, 'image/')) {
            return;
        }

        $stillReferenced = Article::query()->where('image_path', $path)->exists()
            || Development::query()->where('image_path', $path)->exists()
            || Gallery::query()->where('image_path', $path)->exists()
            || Product::query()->where('image_path', $path)->exists()
            || VillageOfficial::query()->where('photo_path', $path)->exists()
            || Institution::query()->where('logo_path', $path)->exists();

        if (! $stillReferenced) {
            Storage::disk('public')->delete($path);
        }
    }

    private function notifyBusinessOwnerOfPublicationChange(Model $record, string $section, bool $wasPublic): void
    {
        if ($section !== 'produk' || (bool) $record->is_public === $wasPublic) {
            return;
        }

        $owner = $record->umkm?->owner;
        if ($owner) {
            $message = $record->is_public
                ? 'Produk '.$record->title.' telah ditampilkan pada etalase publik.'
                : 'Produk '.$record->title.' tidak lagi ditampilkan pada etalase publik.';
            $owner->notify(new StatusUpdated($message, route('business-products.index')));
        }
    }

    private function save(Request $request, string $section, Model $record): void
    {
        $rules = [];
        foreach (ContentCatalog::get($section)['fields'] as $field => $label) {
            $rules[$field] = match (ContentCatalog::inputType($field)) {
                'file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'checkbox' => ['required', 'boolean'],
                'datetime-local' => [$field === 'starts_at' ? 'required' : 'nullable', 'date'],
                'number' => ['required', 'numeric', 'min:0', 'max:1000000000000'],
                'email' => ['nullable', 'email', 'max:255'],
                'textarea' => ['required', 'string', 'max:20000'],
                default => ['required', 'string', 'max:255'],
            };
        }
        if (isset($rules['ends_at'])) {
            $rules['ends_at'][] = 'after_or_equal:starts_at';
        }
        if (isset($rules['progress'])) {
            $rules['progress'] = ['required', 'integer', 'between:0,100'];
        }
        if (isset($rules['year'])) {
            $rules['year'] = ['required', 'integer', 'between:1900,2200'];
        }
        foreach (['population', 'family_count', 'hamlet_count', 'sort_order', 'budget', 'stock'] as $field) {
            if (isset($rules[$field])) {
                $rules[$field][] = 'integer';
            }
        }
        if (isset($rules['hamlet_count'])) {
            $rules['hamlet_count'][] = 'max:255';
        }
        if (isset($rules['sort_order'])) {
            $rules['sort_order'][] = 'max:65535';
        }
        if (isset($rules['stock'])) {
            $rules['stock'] = ['required', 'integer', 'between:0,1000000'];
        }
        if (isset($rules['area_km2'])) {
            $rules['area_km2'][] = 'max:999999.99';
        }
        if (isset($rules['type'])) {
            $rules['type'][] = 'in:berita,kegiatan';
        }
        if (isset($rules['status'])) {
            $rules['status'][] = 'in:rencana,berjalan,selesai';
        }
        foreach (['duties', 'fee_note'] as $field) {
            if (isset($rules[$field])) {
                $rules[$field] = ['nullable', 'string', 'max:2000'];
            }
        }
        if (isset($rules['fee'])) {
            $rules['fee'] = ['nullable', 'integer', 'min:0', 'max:1000000000'];
        }
        if (isset($rules['department_id'])) {
            $rules['department_id'] = ['required', Rule::exists('departments', 'id')->where('is_active', true)];
        }
        if (isset($rules['category'])) {
            $categories = $section === 'produk' ? Product::CATEGORIES : Institution::CATEGORIES;
            $rules['category'] = ['nullable', Rule::in(array_keys($categories))];
        }
        if ($section === 'pemerintah') {
            $rules['unit'] = ['nullable', Rule::in(array_keys(VillageOfficial::UNITS))];
            $rules['availability'] = ['nullable', Rule::in(array_keys(VillageOfficial::AVAILABILITY))];
            $rules['availability_date'] = ['nullable', 'required_with:availability', 'date'];
        }
        foreach (['history', 'agriculture', 'greeting', 'boundaries', 'office_hours'] as $field) {
            if (isset($rules[$field])) {
                $rules[$field] = ['nullable', 'string', 'max:'.($field === 'office_hours' ? 255 : 20000)];
            }
        }
        if ($section === 'produk') {
            $rules['umkm_id'] = ['required', Rule::exists('umkms', 'id')->where('status', 'approved')];
            $rules['unit'] = ['required', 'string', 'max:50'];
            $rules['price'] = ['nullable', 'integer', 'between:0,1000000000000'];
        }
        if ($section === 'galeri' && ! $record->exists) {
            $rules['image_path'][0] = 'required';
        }
        $data = $request->validate($rules);
        foreach ($data as $field => $value) {
            if (ContentCatalog::inputType($field) === 'file') {
                unset($data[$field]);
                if ($request->hasFile($field)) {
                    $data[$field] = $request->file($field)->store('documentation', 'public');
                }
            }
            if (in_array($field, ['members', 'programs', 'requirements', 'missions'])) {
                $data[$field] = array_values(array_filter(array_map('trim', preg_split('/\R/', $value))));
            }
        }
        if (in_array($section, ['berita', 'pengumuman', 'agenda']) && ! $record->exists) {
            $data['institution_id'] = $request->user()->isInstitutionManager() ? $request->user()->institution_id : null;
        }
        if ($section === 'pengumuman') {
            $data['type'] = 'pengumuman';
        }
        if (in_array($section, ['berita', 'pengumuman', 'lembaga', 'pelayanan']) && ! $record->exists) {
            $data['slug'] = Str::slug($data['title'] ?? $data['name']).'-'.Str::lower(Str::random(8));
        }
        $record->fill($data)->save();
    }
}
