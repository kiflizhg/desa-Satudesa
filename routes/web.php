<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BusinessProductController;
use App\Http\Controllers\CmsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\ReportAssignmentController;
use App\Http\Controllers\ReportCategoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentAccountRecoveryController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\SystemMessageController;
use App\Http\Controllers\UmkmAdminController;
use App\Http\Controllers\UmkmCommunicationController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\UmkmOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/situs', [HomeController::class, 'publicSite'])->name('public.home');
Route::get('/informasi/{section}', [PublicContentController::class, 'index'])->name('public.index');
Route::get('/informasi/{section}/{record}', [PublicContentController::class, 'show'])->whereNumber('record')->name('public.show');
Route::get('/cari', [PublicContentController::class, 'search'])->name('public.search');
Route::get('/profil-desa', [PublicContentController::class, 'topic'])->defaults('topic', 'profil')->name('public.profile');
Route::get('/desa/{topic}', [PublicContentController::class, 'topic'])->whereIn('topic', ['sejarah', 'visi-misi', 'wilayah', 'galeri'])->name('public.topic');
Route::get('/belanja-desa', [PublicContentController::class, 'index'])->defaults('section', 'umkm')->name('marketplace.index');
Route::get('/pelayanan', [PublicContentController::class, 'index'])->defaults('section', 'pelayanan')->name('services.index');
Route::get('/aspirasi', [PublicContentController::class, 'topic'])->defaults('topic', 'aspirasi')->name('aspirasi.index');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/lupa-kata-sandi', [PasswordRecoveryController::class, 'requestResetLink'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordRecoveryController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/pemulihan-akun-warga', [PasswordRecoveryController::class, 'residentRecoveryForm'])->name('resident-recovery.create');
    Route::post('/pemulihan-akun-warga', [PasswordRecoveryController::class, 'requestResidentRecovery'])->middleware('throttle:3,1')->name('resident-recovery.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware('auth')->get('/akun/menunggu-verifikasi', function (Request $request) {
    abort_unless($request->user()->hasRole('warga'), 404);
    if ($request->user()->verification_status === 'approved') {
        return redirect()->route('dashboard');
    }

    return view('auth.pending-verification', [
        'verificationStatus' => $request->user()->verification_status,
        'verificationNote' => $request->user()->verification_note,
    ]);
})->name('accounts.status');

Route::middleware(['auth', 'account.active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
    Route::get('/aspirasi/kirim', [ReportController::class, 'create'])->name('submissions.create');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/laporan/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('/laporan/{report}/tanggapan', [ReportController::class, 'respond'])->name('reports.respond');
    Route::patch('/laporan/{report}/status', [ReportController::class, 'transition'])->name('reports.transition');
    Route::post('/laporan/{report}/disposisi', [ReportController::class, 'dispatch'])->name('reports.dispatch');
    Route::get('/lampiran-laporan/{attachment}', [ReportController::class, 'attachment'])->name('reports.attachments.show');
    Route::get('/penugasan', [ReportAssignmentController::class, 'index'])->name('assignments.index');
    Route::patch('/penugasan/{assignment}/terima', [ReportAssignmentController::class, 'accept'])->name('assignments.accept');
    Route::post('/penugasan/{assignment}/hasil', [ReportAssignmentController::class, 'submitResult'])->name('assignments.result');
    Route::get('/akun', [AccountController::class, 'index'])->middleware('permission:accounts.manage')->name('accounts.index');
    Route::get('/admin/peran', [RolePermissionController::class, 'index'])->middleware('permission:roles.manage')->name('roles.index');
    Route::patch('/admin/peran/sekdes/cms', [RolePermissionController::class, 'updateSecretaryCms'])->middleware('permission:roles.manage')->name('roles.secretary-cms.update');
    Route::post('/akun/perangkat', [AccountController::class, 'storeOfficial'])->middleware('permission:officials.manage')->name('accounts.officials.store');
    Route::post('/akun/admin-umkm', [AccountController::class, 'storeUmkmAdmin'])->middleware('permission:officials.manage')->name('accounts.umkm-admins.store');
    Route::patch('/akun/{user}/verifikasi', [AccountController::class, 'verifyResident'])->middleware('permission:residents.verify')->name('accounts.verify');
    Route::patch('/akun/{user}/status', [AccountController::class, 'updateStatus'])->middleware('permission:accounts.manage')->name('accounts.status.update');
    Route::patch('/akun/pemulihan-warga/{recovery}', [ResidentAccountRecoveryController::class, 'review'])->middleware('permission:accounts.manage')->name('accounts.recovery.review');
    Route::delete('/akun/{user}', [AccountController::class, 'destroyResident'])->middleware('permission:accounts.manage')->name('accounts.residents.destroy');
    Route::get('/konten', [CmsController::class, 'index'])->middleware('permission:cms.manage')->name('cms.index');
    Route::post('/konten/berita', [CmsController::class, 'storeNews'])->middleware('permission:cms.manage')->name('cms.news.store');
    Route::patch('/konten/berita/{news}', [CmsController::class, 'updateNews'])->middleware('permission:cms.manage')->name('cms.news.update');
    Route::delete('/konten/berita/{news}', [CmsController::class, 'deleteNews'])->middleware('permission:cms.manage')->name('cms.news.destroy');
    Route::post('/konten/pengumuman', [CmsController::class, 'storeAnnouncement'])->middleware('permission:cms.manage')->name('cms.announcements.store');
    Route::patch('/konten/pengumuman/{announcement}', [CmsController::class, 'updateAnnouncement'])->middleware('permission:cms.manage')->name('cms.announcements.update');
    Route::delete('/konten/pengumuman/{announcement}', [CmsController::class, 'deleteAnnouncement'])->middleware('permission:cms.manage')->name('cms.announcements.destroy');
    Route::post('/konten/halaman', [CmsController::class, 'storePage'])->middleware('permission:cms.manage')->name('cms.pages.store');
    Route::get('/konten/halaman/{page}', [CmsController::class, 'editPage'])->middleware('permission:cms.manage')->name('cms.pages.edit');
    Route::post('/konten/halaman/{page}/bagian', [CmsController::class, 'storeSection'])->middleware('permission:cms.manage')->name('cms.sections.store');
    Route::patch('/konten/halaman/{page}/bagian/{section}', [CmsController::class, 'updateSection'])->middleware('permission:cms.manage')->name('cms.sections.update');
    Route::delete('/konten/halaman/{page}/bagian/{section}', [CmsController::class, 'deleteSection'])->middleware('permission:cms.manage')->name('cms.sections.destroy');
    Route::patch('/konten/pengaturan', [CmsController::class, 'updateSettings'])->middleware('permission:cms.manage')->name('cms.settings.update');
    Route::post('/konten/media', [CmsController::class, 'uploadMedia'])->middleware('permission:cms.manage')->name('cms.media.store');
    Route::delete('/konten/media/{media}', [CmsController::class, 'deleteMedia'])->middleware('permission:cms.manage')->name('cms.media.destroy');
    Route::get('/admin/bidang', [DepartmentController::class, 'index'])->middleware('permission:officials.manage')->name('departments.index');
    Route::post('/admin/bidang', [DepartmentController::class, 'store'])->middleware('permission:officials.manage')->name('departments.store');
    Route::patch('/admin/bidang/{department}', [DepartmentController::class, 'update'])->middleware('permission:officials.manage')->name('departments.update');
    Route::delete('/admin/bidang/{department}', [DepartmentController::class, 'destroy'])->middleware('permission:officials.manage')->name('departments.destroy');
    Route::get('/sekdes/kategori-laporan', [ReportCategoryController::class, 'index'])->middleware('permission:reports.categories.manage')->name('report-categories.index');
    Route::patch('/sekdes/kategori-laporan/{category}', [ReportCategoryController::class, 'update'])->middleware('permission:reports.categories.manage')->name('report-categories.update');
    Route::get('/usaha', [UmkmController::class, 'index'])->name('umkms.index');
    Route::post('/usaha', [UmkmController::class, 'store'])->name('umkms.store');
    Route::patch('/usaha/{business}', [UmkmController::class, 'updateBusiness'])->name('umkms.update');
    Route::get('/usaha/produk', [BusinessProductController::class, 'index'])->middleware('permission:products.own.manage')->name('business-products.index');
    Route::post('/usaha/produk', [BusinessProductController::class, 'store'])->middleware('permission:products.own.manage')->name('business-products.store');
    Route::patch('/usaha/produk/{product}', [BusinessProductController::class, 'update'])->middleware('permission:products.own.manage')->name('business-products.update');
    Route::get('/admin-umkm', [UmkmAdminController::class, 'index'])->middleware('permission:umkm.manage')->name('umkm-admin.index');
    Route::get('/admin-umkm/pesan-warga', [UmkmCommunicationController::class, 'inbox'])->middleware('permission:umkm.manage')->name('umkm-admin.messages.index');
    Route::get('/usaha/{business}/komunikasi', [UmkmCommunicationController::class, 'show'])->name('umkm.messages.show');
    Route::post('/usaha/{business}/komunikasi', [UmkmCommunicationController::class, 'store'])->name('umkm.messages.store');
    Route::patch('/admin-umkm/pendaftaran/{registration}', [UmkmAdminController::class, 'review'])->middleware('permission:umkm.review')->name('umkm-admin.review');
    Route::patch('/admin-umkm/produk/{product}', [UmkmAdminController::class, 'moderateProduct'])->middleware('permission:umkm.products.moderate')->name('umkm-admin.products.moderate');
    Route::post('/admin-umkm/kategori-produk', [UmkmAdminController::class, 'storeCategory'])->middleware('permission:umkm.manage')->name('umkm-admin.categories.store');
    Route::get('/pesanan', [UmkmOrderController::class, 'index'])->name('umkm-orders.index');
    Route::post('/pesanan/{product}', [UmkmOrderController::class, 'store'])->middleware('permission:products.own.manage')->name('umkm-orders.store');
    Route::patch('/admin-umkm/pesanan/{order}/teruskan', [UmkmOrderController::class, 'forward'])->middleware('permission:umkm.manage')->name('umkm-admin.orders.forward');
    Route::patch('/pesanan/{order}/status', [UmkmOrderController::class, 'updateStatus'])->name('umkm-orders.status');
    Route::get('/notifikasi', [ProfileController::class, 'notifications'])->name('notifications.index');
    Route::get('/koordinasi', [SystemMessageController::class, 'index'])->name('system-messages.index');
    Route::post('/koordinasi', [SystemMessageController::class, 'store'])->name('system-messages.store');
    Route::get('/koordinasi/{threadId}', [SystemMessageController::class, 'show'])->name('system-messages.show');
    Route::post('/koordinasi/{threadId}/balas', [SystemMessageController::class, 'reply'])->name('system-messages.reply');
    Route::post('/notifikasi/{notification}/dibaca', [ProfileController::class, 'readNotification'])->name('notifications.read');
    Route::get('/profil-saya', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil-saya', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil-saya', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
