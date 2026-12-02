<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewResidentRequest;
use App\Http\Requests\StoreOfficialAccountRequest;
use App\Http\Requests\StoreUmkmAdminAccountRequest;
use App\Models\ActivityLog;
use App\Models\OfficialDepartment;
use App\Models\ResidentAccountRecovery;
use App\Models\User;
use App\Services\AccountManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('accounts.manage'), 403);
        $category = $request->string('kategori', 'warga')->toString();
        abort_unless(in_array($category, ['warga', 'perangkat', 'admin_umkm'], true), 404);

        $users = User::query()->with(['roles', 'residentProfile', 'villageOfficial.department'])
            ->whereHas('roles', fn ($query) => $query->where('roles.slug', $category))
            ->when($request->filled('status') && $category === 'warga', fn ($query) => $query->where('verification_status', $request->string('status')->toString()))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = $request->string('q')->toString();
                $query->where(fn ($searchQuery) => $searchQuery->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
            })->latest('id')->paginate(20)->withQueryString();

        $invalidResidentReasons = $category === 'warga'
            ? $users->getCollection()->mapWithKeys(fn (User $account): array => [$account->id => [
                'invalid_nik' => $account->residentProfile === null || preg_match('/^\d{16}$/', $account->residentProfile->nik) !== 1,
                'missing_address' => $account->residentProfile === null || blank($account->residentProfile->address),
            ]])
            : collect();

        return view('accounts.index', [
            'users' => $users,
            'category' => $category,
            'departments' => OfficialDepartment::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'verificationStatuses' => ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'],
            'invalidResidentReasons' => $invalidResidentReasons,
            'residentRecoveries' => $category === 'warga'
                ? ResidentAccountRecovery::query()->where('status', 'pending')->whereHas('resident')
                    ->with('resident.residentProfile')->latest('submitted_at')->get()
                : collect(),
            'accountActivity' => $request->user()->hasRole('admin_utama')
                ? ActivityLog::query()->whereIn('action', [
                    'account.password_reset',
                    'account.password_changed',
                    'resident.recovery_requested',
                    'resident.recovery_approved',
                    'resident.recovery_rejected',
                ])->with(['actor', 'subject'])->latest('created_at')->limit(20)->get()
                : collect(),
        ]);
    }

    public function storeOfficial(StoreOfficialAccountRequest $request, AccountManagementService $service): RedirectResponse
    {
        $service->createOfficial($request->user(), $request->validated());

        return back()->with('success', 'Akun perangkat berhasil dibuat.');
    }

    public function storeUmkmAdmin(StoreUmkmAdminAccountRequest $request, AccountManagementService $service): RedirectResponse
    {
        $service->createUmkmAdmin($request->user(), $request->validated());

        return back()->with('success', 'Akun Admin UMKM berhasil dibuat.');
    }

    public function verifyResident(ReviewResidentRequest $request, User $user, AccountManagementService $service): RedirectResponse
    {
        $service->verifyResident($request->user(), $user, $request->validated('status'), $request->validated('verification_note'));

        return back()->with('success', 'Keputusan verifikasi warga tersimpan.');
    }

    public function updateStatus(Request $request, User $user, AccountManagementService $service): RedirectResponse
    {
        $data = $request->validate(['account_status' => ['required', 'in:active,disabled']]);
        $service->setAccountStatus($request->user(), $user, $data['account_status']);

        return back()->with('success', 'Status akun diperbarui.');
    }

    public function destroyResident(Request $request, User $user, AccountManagementService $service): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'in:invalid_nik,missing_address'],
        ]);
        $service->deleteResidentWithInvalidData($request->user(), $user, $data['reason']);

        return back()->with('success', 'Akun warga dengan data yang tidak memenuhi syarat telah dihapus.');
    }
}
