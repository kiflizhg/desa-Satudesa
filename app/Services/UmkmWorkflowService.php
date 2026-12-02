<?php

namespace App\Services;

use App\Models\UmkmBusiness;
use App\Models\UmkmCategory;
use App\Models\UmkmProduct;
use App\Models\UmkmProductCategory;
use App\Models\UmkmRegistration;
use App\Models\User;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UmkmWorkflowService
{
    /** @param array{name: string, category_id: int, description: string, phone: string, address: string, social_links?: array<string, string|null>} $data */
    public function registerBusiness(User $owner, array $data): UmkmBusiness
    {
        if (! $owner->isVerifiedResident()) {
            throw ValidationException::withMessages(['account' => 'Akun warga harus disetujui sebelum mendaftarkan usaha.']);
        }

        $business = DB::transaction(function () use ($owner, $data): UmkmBusiness {
            $category = UmkmCategory::query()->whereKey($data['category_id'])->where('is_active', true)->firstOrFail();
            $business = UmkmBusiness::query()->create([
                'owner_id' => $owner->id,
                'category_id' => $category->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower((string) Str::ulid()),
                'description' => $data['description'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'social_links' => array_filter($data['social_links'] ?? []),
                'status' => 'pending_review',
            ]);
            $business->registration()->create(['status' => 'pending', 'submitted_at' => now()]);

            return $business;
        });

        $this->notifyAdmins('Pendaftaran usaha '.$business->name.' menunggu pemeriksaan.', route('umkm-admin.index'));

        return $business;
    }

    /** @param array{name: string, category_id: int, description: string, phone: string, address: string, social_links?: array<string, string|null>} $data */
    public function updateOwnedBusiness(User $owner, UmkmBusiness $business, array $data): UmkmBusiness
    {
        if ($business->owner_id !== $owner->id || ! $owner->hasPermission('umkm.own.manage') || ! in_array($business->status, ['approved', 'revision_requested'], true)) {
            throw ValidationException::withMessages(['business' => 'Usaha ini tidak dapat diubah oleh akun Anda.']);
        }

        $updatedBusiness = DB::transaction(function () use ($business, $data): UmkmBusiness {
            $category = UmkmCategory::query()->whereKey($data['category_id'])->where('is_active', true)->firstOrFail();
            $business->update([
                'name' => $data['name'],
                'category_id' => $category->id,
                'description' => $data['description'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'social_links' => array_filter($data['social_links'] ?? []),
                'status' => 'pending_review',
            ]);
            $business->registration()->update(['status' => 'pending', 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'submitted_at' => now()]);

            return $business->fresh();
        });

        $this->notifyAdmins('Perubahan usaha '.$updatedBusiness->name.' menunggu pemeriksaan ulang.', route('umkm-admin.index'));

        return $updatedBusiness;
    }

    public function reviewRegistration(User $reviewer, UmkmRegistration $registration, string $status, ?string $note = null): UmkmRegistration
    {
        if (! $reviewer->hasRole('admin_umkm') || ! $reviewer->hasPermission('umkm.review') || ! in_array($status, ['approved', 'rejected', 'revision_requested'], true)) {
            throw ValidationException::withMessages(['status' => 'Keputusan pendaftaran UMKM tidak valid.']);
        }
        if ($status !== 'approved' && blank($note)) {
            throw ValidationException::withMessages(['review_note' => 'Catatan wajib diisi saat meminta perbaikan atau menolak usaha.']);
        }

        return DB::transaction(function () use ($reviewer, $registration, $status, $note): UmkmRegistration {
            $locked = UmkmRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! in_array($locked->status, ['pending', 'revision_requested'], true)) {
                throw ValidationException::withMessages(['status' => 'Pendaftaran ini sudah diputuskan.']);
            }

            $locked->update(['status' => $status, 'reviewed_by' => $reviewer->id, 'review_note' => $note, 'reviewed_at' => now()]);
            $locked->business()->update(['status' => match ($status) {
                'approved' => 'approved',
                'rejected' => 'rejected',
                default => 'revision_requested',
            }]);
            $locked->business->owner->notify(new PortalNotice(
                'Pendaftaran UMKM '.$locked->business->name.': '.$status.'. '.($note ?? ''),
                route('umkms.index'),
            ));

            return $locked->fresh();
        });
    }

    /** @param array{category_id: int, title: string, description: string, price: int, stock: int, unit: string} $data */
    public function addOwnedProduct(User $owner, UmkmBusiness $business, array $data): UmkmProduct
    {
        if ($business->owner_id !== $owner->id || $business->status !== 'approved' || ! $owner->hasPermission('products.own.manage')) {
            throw ValidationException::withMessages(['business' => 'Produk hanya dapat ditambahkan pada usaha milik sendiri yang sudah disetujui.']);
        }

        $category = UmkmProductCategory::query()->whereKey($data['category_id'])->where('is_active', true)->firstOrFail();

        return $business->products()->create([
            'category_id' => $category->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower((string) Str::ulid()),
            'description' => $data['description'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'unit' => $data['unit'],
            'status' => 'pending_review',
        ]);
    }

    /** @param array{category_id: int, title: string, description: string, price: int, stock: int, unit: string} $data */
    public function updateOwnedProduct(User $owner, UmkmProduct $product, array $data): UmkmProduct
    {
        if ($product->business->owner_id !== $owner->id || $product->business->status !== 'approved' || ! $owner->hasPermission('products.own.manage')) {
            throw ValidationException::withMessages(['product' => 'Produk ini bukan milik usaha akun Anda.']);
        }

        $category = UmkmProductCategory::query()->whereKey($data['category_id'])->where('is_active', true)->firstOrFail();

        $product->update([
            'category_id' => $category->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower((string) Str::ulid()),
            'description' => $data['description'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'unit' => $data['unit'],
            'status' => 'pending_review',
            'published_at' => null,
            'moderated_by' => null,
            'moderation_note' => null,
        ]);

        return $product->fresh();
    }

    public function moderateProduct(User $reviewer, UmkmProduct $product, string $status, ?string $note = null): UmkmProduct
    {
        if (! $reviewer->hasRole('admin_umkm') || ! $reviewer->hasPermission('umkm.products.moderate') || ! in_array($status, ['published', 'rejected'], true)) {
            throw ValidationException::withMessages(['status' => 'Moderasi produk tidak diizinkan.']);
        }
        if ($status === 'rejected' && blank($note)) {
            throw ValidationException::withMessages(['moderation_note' => 'Catatan wajib diisi saat menolak produk.']);
        }

        if ($product->status !== 'pending_review') {
            throw ValidationException::withMessages(['status' => 'Produk ini tidak sedang menunggu moderasi.']);
        }

        $product->update([
            'status' => $status,
            'moderated_by' => $reviewer->id,
            'moderation_note' => $note,
            'published_at' => $status === 'published' ? now() : null,
        ]);
        $product->business->owner->notify(new PortalNotice('Produk '.$product->title.': '.$status.'. '.($note ?? ''), route('umkms.index')));

        return $product->fresh();
    }

    private function notifyAdmins(string $message, string $url): void
    {
        User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', 'admin_umkm'))->get()
            ->each(fn (User $admin): mixed => $admin->notify(new PortalNotice($message, $url)));
    }
}
