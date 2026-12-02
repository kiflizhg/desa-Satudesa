<?php

namespace App\Services;

use App\Models\PublicService;
use App\Models\Report;
use App\Models\ReportAssignment;
use App\Models\ReportCategory;
use App\Models\ReportResponse;
use App\Models\User;
use App\Notifications\ReportUpdated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReportWorkflowService
{
    public function createReport(User $reporter, ReportCategory $category, array $data, ?UploadedFile $attachment = null, ?PublicService $service = null): Report
    {
        if (! $reporter->hasPermission('reports.create')
            || ($reporter->hasRole('warga') && ! $reporter->isVerifiedResident())
            || ! $category->is_active) {
            throw ValidationException::withMessages(['report' => 'Akun atau kategori laporan tidak dapat digunakan.']);
        }

        $sourceRole = $reporter->roles()->orderBy('roles.id')->value('roles.slug');
        if (! in_array($sourceRole, ['admin_utama', 'admin_umkm', 'perangkat', 'warga'], true)) {
            throw ValidationException::withMessages(['report' => 'Peran ini tidak dapat membuat laporan.']);
        }

        if (($category->slug === 'pelayanan') !== ($service !== null)
            || ($service !== null && (! $reporter->hasRole('warga') || ! $service->is_active || ! $service->department?->is_active))) {
            throw ValidationException::withMessages(['service_id' => 'Pilih jenis pelayanan aktif yang sesuai dengan permohonan warga.']);
        }

        $serviceOfficer = null;
        if ($service !== null) {
            $serviceOfficer = User::query()
                ->where('account_status', 'active')
                ->whereHas('roles', fn ($query) => $query->where('roles.slug', 'perangkat'))
                ->whereHas('villageOfficial', fn ($query) => $query->where('department_id', $service->department_id))
                ->orderBy('id')
                ->first();

            if ($serviceOfficer === null) {
                throw ValidationException::withMessages(['service_id' => 'Petugas bidang '.$service->department->name.' belum tersedia. Silakan hubungi kantor desa.']);
            }
        }

        $storedPath = $attachment?->store('reports', 'local');

        try {
            $report = DB::transaction(function () use ($reporter, $category, $data, $sourceRole, $storedPath, $attachment, $service, $serviceOfficer): Report {
                $initialStatus = $service !== null ? 'assigned' : 'pending_review';
                $report = Report::query()->create([
                    'reference_number' => 'CPK-'.now()->format('Ymd').'-'.Str::upper((string) Str::ulid()),
                    'reporter_id' => $reporter->id,
                    'category_id' => $category->id,
                    'public_service_id' => $service?->id,
                    'source_role' => $sourceRole,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'status' => $initialStatus,
                    'priority' => $data['priority'] ?? 'normal',
                    'submitted_at' => now(),
                ]);

                if ($service !== null && $serviceOfficer !== null) {
                    $assignment = $report->assignments()->create([
                        'dispatched_by' => null,
                        'assigned_to' => $serviceOfficer->id,
                        'department_id' => $service->department_id,
                        'dispatch_note' => 'Permohonan '.$service->name.' dari warga. Terima tugas dan kirim hasilnya kepada Sekdes.',
                        'is_automatic' => true,
                        'status' => 'assigned',
                        'dispatched_at' => now(),
                    ]);

                    $report->update(['current_assignment_id' => $assignment->id]);
                }

                $report->statusHistories()->create([
                    'actor_id' => $reporter->id,
                    'from_status' => null,
                    'to_status' => $initialStatus,
                    'note' => $service !== null
                        ? 'Permohonan pelayanan diteruskan langsung kepada bidang '.$service->department->name.'. Hasil pekerjaan dikirim kepada Sekdes untuk ditinjau.'
                        : 'Laporan diterima dan menunggu pemeriksaan Sekdes.',
                ]);

                if ($storedPath !== null && $attachment !== null) {
                    $report->attachments()->create([
                        'uploaded_by' => $reporter->id,
                        'disk' => 'local',
                        'path' => $storedPath,
                        'original_name' => $attachment->getClientOriginalName(),
                        'mime_type' => $attachment->getMimeType() ?: 'application/octet-stream',
                        'size_bytes' => $attachment->getSize(),
                    ]);
                }

                return $report;
            });
        } catch (\Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        if ($serviceOfficer !== null) {
            $serviceOfficer->notify(new ReportUpdated('Permohonan pelayanan '.$report->reference_number.' menunggu ditangani.', route('assignments.index')));
            $reporter->notify(new ReportUpdated('Permohonan '.$service->name.' sudah dikirim langsung ke bidang '.$service->department->name.'.', route('reports.show', $report)));
        } else {
            $this->notifyRole('sekdes', 'Laporan '.$report->reference_number.' menunggu pemeriksaan.', route('reports.show', $report));
        }

        return $report;
    }

    public function transitionStatus(User $actor, Report $report, string $nextStatus, ?string $note = null): Report
    {
        $canReview = $actor->hasRole('sekdes') && $actor->hasPermission('reports.review');
        $canArchive = $actor->hasRole('sekdes') && $actor->hasPermission('reports.archive');
        if (! $actor->hasRole('sekdes') || (! $canReview && ! ($nextStatus === 'archived' && $canArchive)) || ($nextStatus === 'archived' && ! $canArchive)) {
            throw ValidationException::withMessages(['status' => 'Hanya Sekdes yang dapat menetapkan status akhir laporan.']);
        }

        return DB::transaction(function () use ($actor, $report, $nextStatus, $note): Report {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $allowedStatuses = match ($locked->status) {
                'pending_review' => ['verified', 'rejected'],
                'verified' => ['in_progress', 'rejected'],
                'in_progress' => $locked->current_assignment_id === null ? ['completed', 'rejected'] : [],
                'awaiting_secretary_review' => ['completed', 'revision_requested', 'rejected'],
                'completed' => ['archived'],
                default => [],
            };

            if (! in_array($nextStatus, $allowedStatuses, true)) {
                throw ValidationException::withMessages(['status' => 'Transisi status laporan tidak valid.']);
            }

            $previousStatus = $locked->status;
            $locked->update([
                'status' => $nextStatus,
                'followed_up_at' => $locked->followed_up_at ?? now(),
                'completed_at' => $nextStatus === 'completed' ? now() : null,
            ]);

            if ($locked->current_assignment_id !== null && in_array($nextStatus, ['completed', 'revision_requested', 'rejected'], true)) {
                $locked->currentAssignment()->update([
                    'status' => $nextStatus === 'completed' ? 'closed' : $nextStatus,
                    'closed_at' => $nextStatus === 'completed' ? now() : null,
                ]);
            }

            $locked->statusHistories()->create([
                'actor_id' => $actor->id,
                'from_status' => $previousStatus,
                'to_status' => $nextStatus,
                'note' => $note,
            ]);

            $locked->reporter->notify(new ReportUpdated('Status laporan '.$locked->reference_number.' diperbarui: '.$nextStatus.'.', route('reports.show', $locked)));

            return $locked->fresh();
        });
    }

    public function dispatch(User $secretary, Report $report, User $device, string $note): ReportAssignment
    {
        if (! $secretary->hasRole('sekdes') || ! $secretary->hasPermission('reports.dispatch') || ! $device->hasRole('perangkat') || ! $device->isActive()) {
            throw ValidationException::withMessages(['assigned_to' => 'Disposisi hanya dapat dikirim Sekdes kepada perangkat aktif.']);
        }

        $official = $device->villageOfficial;
        if ($official === null || $official->department_id === null || ! $official->department?->is_active) {
            throw ValidationException::withMessages(['assigned_to' => 'Perangkat harus memiliki bidang aktif sebelum menerima tugas.']);
        }

        return DB::transaction(function () use ($secretary, $report, $device, $note, $official): ReportAssignment {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            if (! in_array($locked->status, ['verified', 'revision_requested', 'in_progress'], true)) {
                throw ValidationException::withMessages(['report' => 'Laporan harus diperiksa Sekdes sebelum didisposisikan.']);
            }

            if ($locked->current_assignment_id !== null) {
                ReportAssignment::query()->whereKey($locked->current_assignment_id)->update(['status' => 'superseded', 'closed_at' => now()]);
            }

            $assignment = $locked->assignments()->create([
                'dispatched_by' => $secretary->id,
                'assigned_to' => $device->id,
                'department_id' => $official->department_id,
                'dispatch_note' => $note,
                'status' => 'assigned',
                'dispatched_at' => now(),
            ]);

            $fromStatus = $locked->status;
            $locked->update(['status' => 'assigned', 'current_assignment_id' => $assignment->id, 'followed_up_at' => now()]);
            $locked->statusHistories()->create([
                'actor_id' => $secretary->id,
                'from_status' => $fromStatus,
                'to_status' => 'assigned',
                'note' => $note,
            ]);

            $device->notify(new ReportUpdated('Penugasan baru '.$locked->reference_number.' dari Sekdes.', route('assignments.index')));
            $locked->reporter->notify(new ReportUpdated('Laporan '.$locked->reference_number.' diteruskan kepada perangkat terkait.', route('reports.show', $locked)));

            return $assignment;
        });
    }

    public function acceptAssignment(User $device, ReportAssignment $assignment): ReportAssignment
    {
        return DB::transaction(function () use ($device, $assignment): ReportAssignment {
            $locked = ReportAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            if (! $device->hasRole('perangkat') || ! $device->hasPermission('assignments.accept') || $locked->assigned_to !== $device->id || $locked->status !== 'assigned') {
                throw ValidationException::withMessages(['assignment' => 'Penugasan ini tidak dapat diterima oleh akun Anda.']);
            }

            $locked->update(['status' => 'in_progress', 'accepted_at' => now()]);
            $locked->report()->update(['status' => 'in_progress', 'followed_up_at' => now()]);

            return $locked->fresh();
        });
    }

    public function submitAssignmentResult(User $device, ReportAssignment $assignment, string $body, ?UploadedFile $attachment = null): ReportResponse
    {
        if (! $device->hasRole('perangkat') || ! $device->hasPermission('assignments.submit_result')) {
            throw ValidationException::withMessages(['assignment' => 'Akun Anda tidak dapat mengirim hasil penugasan.']);
        }

        $storedPath = $attachment?->store('reports/results', 'local');
        try {
            return DB::transaction(function () use ($device, $assignment, $body, $storedPath, $attachment): ReportResponse {
                $locked = ReportAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
                if ($locked->assigned_to !== $device->id || $locked->status !== 'in_progress') {
                    throw ValidationException::withMessages(['assignment' => 'Penugasan tidak aktif atau bukan milik akun Anda.']);
                }

                $response = $locked->report->responses()->create([
                    'assignment_id' => $locked->id,
                    'author_id' => $device->id,
                    'kind' => 'work_result',
                    'visibility' => 'internal',
                    'body' => $body,
                ]);

                if ($storedPath !== null && $attachment !== null) {
                    $locked->report->attachments()->create([
                        'response_id' => $response->id,
                        'uploaded_by' => $device->id,
                        'disk' => 'local',
                        'path' => $storedPath,
                        'original_name' => $attachment->getClientOriginalName(),
                        'mime_type' => $attachment->getMimeType() ?: 'application/octet-stream',
                        'size_bytes' => $attachment->getSize(),
                    ]);
                }

                $locked->update(['status' => 'awaiting_secretary_review', 'result_submitted_at' => now()]);
                $report = $locked->report;
                $report->update(['status' => 'awaiting_secretary_review', 'followed_up_at' => now()]);
                $report->statusHistories()->create([
                    'actor_id' => $device->id,
                    'from_status' => 'in_progress',
                    'to_status' => 'awaiting_secretary_review',
                    'note' => 'Hasil pekerjaan dikirim untuk diperiksa Sekdes.',
                ]);

                $this->notifyRole('sekdes', 'Hasil tugas '.$report->reference_number.' menunggu pemeriksaan.', route('reports.show', $report));

                return $response;
            });
        } catch (\Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function addResponse(User $author, Report $report, string $body, string $visibility = 'public'): ReportResponse
    {
        $isReporter = $report->reporter_id === $author->id;
        $isSecretary = $author->hasRole('sekdes') && $author->hasPermission('reports.respond');
        $isUmkmReviewer = $author->hasRole('admin_umkm') && $author->hasPermission('umkm.manage')
            && $report->category()->where('slug', 'umkm')->exists();
        $assignment = $report->currentAssignment()->where('assigned_to', $author->id)
            ->whereIn('status', ['assigned', 'in_progress', 'awaiting_secretary_review'])->latest('id')->first();
        $isAssignedDevice = $author->hasRole('perangkat') && $assignment !== null;

        if (! $isReporter && ! $isSecretary && ! $isAssignedDevice && ! $isUmkmReviewer) {
            throw ValidationException::withMessages(['report' => 'Akun Anda tidak dapat menanggapi laporan ini.']);
        }
        if ($isAssignedDevice && $visibility !== 'internal') {
            throw ValidationException::withMessages(['visibility' => 'Perangkat menyampaikan pembaruan kepada Sekdes melalui catatan internal.']);
        }
        if ($visibility === 'internal' && ! $isSecretary && ! $isAssignedDevice) {
            throw ValidationException::withMessages(['visibility' => 'Catatan internal hanya untuk Sekdes dan perangkat yang ditugaskan.']);
        }
        if (! in_array($visibility, ['public', 'internal'], true)) {
            throw ValidationException::withMessages(['visibility' => 'Jenis visibilitas tanggapan tidak valid.']);
        }

        $response = DB::transaction(fn (): ReportResponse => $report->responses()->create([
            'assignment_id' => $assignment?->id,
            'author_id' => $author->id,
            'kind' => 'comment',
            'visibility' => $visibility,
            'body' => $body,
        ]));

        if ($isReporter) {
            $this->notifyRole('sekdes', 'Ada tanggapan baru dari pelapor untuk '.$report->reference_number.'.', route('reports.show', $report));
        } elseif ($isSecretary || $isAssignedDevice || $isUmkmReviewer) {
            $report->reporter->notify(new ReportUpdated('Ada tanggapan baru untuk laporan '.$report->reference_number.'.', route('reports.show', $report)));
            if ($isAssignedDevice) {
                $this->notifyRole('sekdes', 'Perangkat memperbarui laporan '.$report->reference_number.'.', route('reports.show', $report));
            }
            if ($isUmkmReviewer) {
                $this->notifyRole('sekdes', 'Admin UMKM menanggapi laporan '.$report->reference_number.'.', route('reports.show', $report));
            }
        }

        return $response;
    }

    private function notifyRole(string $roleSlug, string $message, string $url): void
    {
        User::query()->whereHas('roles', fn ($query) => $query->where('roles.slug', $roleSlug))->get()
            ->each(fn (User $user): mixed => $user->notify(new ReportUpdated($message, $url)));
    }
}
