<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUmkmRegistrationRequest;
use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Services\UmkmWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasPermission('umkm.manage')) {
            return redirect()->route('umkm-admin.index');
        }

        abort_unless($user->hasPermission('umkm.own.manage'), 403);

        return view('umkms.index', [
            'businesses' => UmkmBusiness::query()->where('owner_id', $user->id)
                ->with(['category', 'registration', 'products.category'])
                ->withCount(['messages as unread_messages_count' => fn ($query) => $query->where('sender_id', '!=', $user->id)->whereNull('read_at')])
                ->latest('id')->get(),
            'categories' => UmkmCategory::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUmkmRegistrationRequest $request, UmkmWorkflowService $workflow): RedirectResponse
    {
        $workflow->registerBusiness($request->user(), $request->validated());

        return back()->with('success', 'Pendaftaran usaha dikirim kepada Admin UMKM.');
    }

    public function updateBusiness(StoreUmkmRegistrationRequest $request, UmkmBusiness $business, UmkmWorkflowService $workflow): RedirectResponse
    {
        $workflow->updateOwnedBusiness($request->user(), $business, $request->validated());

        return back()->with('success', 'Perubahan usaha dikirim kembali untuk diperiksa Admin UMKM.');
    }
}
