<?php

namespace App\Http\Controllers;

use App\Models\ResidentAccountRecovery;
use App\Services\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResidentAccountRecoveryController extends Controller
{
    public function review(Request $request, ResidentAccountRecovery $recovery, AccountRecoveryService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->reviewResidentRecovery($request->user(), $recovery, $data['status'], $data['review_note'] ?? null);

        return back()->with('success', $data['status'] === 'approved'
            ? 'Pemulihan disetujui. Warga sekarang dapat menggunakan email dan kata sandi baru.'
            : 'Permintaan pemulihan ditolak. Catatan keputusan tersimpan.');
    }
}
