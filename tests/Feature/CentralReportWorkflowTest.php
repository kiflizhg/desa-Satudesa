<?php

namespace Tests\Feature;

use App\Models\OfficialDepartment;
use App\Models\Permission;
use App\Models\PublicService;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ReportUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CentralReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_reviewed_dispatched_to_device_returned_to_secretary_and_archived(): void
    {
        Notification::fake();
        $resident = $this->userWithRole('warga', ['reports.create', 'reports.respond'], ['verification_status' => 'approved']);
        $secretary = $this->userWithRole('sekdes', ['reports.view_all', 'reports.review', 'reports.dispatch', 'reports.respond', 'reports.archive']);
        $device = $this->userWithRole('perangkat', ['assignments.view_own', 'assignments.accept', 'assignments.submit_result']);
        $department = OfficialDepartment::query()->create(['name' => 'Pembangunan', 'slug' => 'pembangunan', 'is_active' => true]);
        $device->villageOfficial()->create(['department_id' => $department->id, 'position' => 'Petugas pembangunan']);
        $category = ReportCategory::query()->create(['name' => 'Pembangunan', 'slug' => 'pembangunan', 'default_department_slug' => 'pembangunan', 'is_active' => true]);

        $this->actingAs($resident)->post(route('reports.store'), [
            'category_id' => $category->id,
            'title' => 'Jalan lingkungan rusak',
            'description' => 'Mohon pemeriksaan jalan di lingkungan warga.',
            'priority' => 'normal',
        ])->assertSessionHasNoErrors();

        $report = Report::query()->sole();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'pending_review', 'source_role' => 'warga']);
        Notification::assertSentTo($secretary, ReportUpdated::class);
        $this->actingAs($device)->get(route('reports.show', $report))->assertForbidden();

        $this->actingAs($secretary)->patch(route('reports.transition', $report), ['status' => 'verified', 'note' => 'Laporan valid.'])->assertSessionHasNoErrors();
        $this->post(route('reports.dispatch', $report), ['assigned_to' => $device->id, 'dispatch_note' => 'Periksa dan dokumentasikan kondisi jalan.'])->assertSessionHasNoErrors();
        $assignment = $report->fresh()->currentAssignment;
        $this->assertDatabaseHas('report_assignments', [
            'id' => $assignment->id,
            'report_id' => $report->id,
            'dispatched_by' => $secretary->id,
            'assigned_to' => $device->id,
            'department_id' => $department->id,
            'status' => 'assigned',
        ]);
        Notification::assertSentTo($device, ReportUpdated::class);

        $otherDevice = $this->userWithRole('perangkat', ['assignments.view_own']);
        $this->actingAs($otherDevice)->get(route('reports.show', $report))->assertForbidden();
        $this->actingAs($device)->patch(route('assignments.accept', $assignment))->assertSessionHasNoErrors();
        $this->post(route('assignments.result', $assignment), ['body' => 'Jalan sudah diperiksa dan dokumentasi dilampirkan kepada Sekdes.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'awaiting_secretary_review']);
        $this->assertDatabaseHas('report_responses', ['report_id' => $report->id, 'author_id' => $device->id, 'kind' => 'work_result', 'visibility' => 'internal']);
        Notification::assertSentTo($secretary, ReportUpdated::class);

        $this->actingAs($secretary)->patch(route('reports.transition', $report), ['status' => 'completed', 'note' => 'Hasil pekerjaan disetujui.'])->assertSessionHasNoErrors();
        $this->patch(route('reports.transition', $report), ['status' => 'archived'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'archived']);
        $this->assertDatabaseHas('report_assignments', ['id' => $assignment->id, 'status' => 'closed']);
        $this->assertDatabaseHas('report_status_histories', ['report_id' => $report->id, 'to_status' => 'archived']);
    }

    public function test_only_admin_umkm_can_access_umkm_reports_and_only_secretary_can_dispatch(): void
    {
        $resident = $this->userWithRole('warga', ['reports.create', 'reports.respond'], ['verification_status' => 'approved']);
        $umkmAdmin = $this->userWithRole('admin_umkm', ['umkm.manage', 'reports.create']);
        $secretary = $this->userWithRole('sekdes', ['reports.view_all', 'reports.review', 'reports.dispatch', 'reports.respond']);
        $umkmCategory = ReportCategory::query()->create(['name' => 'UMKM', 'slug' => 'umkm', 'is_active' => true]);
        $otherCategory = ReportCategory::query()->create(['name' => 'Pelayanan', 'slug' => 'pelayanan', 'is_active' => true]);
        $umkmReport = Report::query()->create($this->reportAttributes($resident, $umkmCategory));
        $otherReport = Report::query()->create($this->reportAttributes($resident, $otherCategory, 'Laporan pelayanan'));

        $this->actingAs($umkmAdmin)->get(route('reports.index'))->assertOk()->assertSee($umkmReport->reference_number)->assertDontSee($otherReport->reference_number);
        $this->get(route('reports.show', $otherReport))->assertForbidden();
        $this->actingAs($umkmAdmin)->post(route('reports.dispatch', $umkmReport), ['assigned_to' => $resident->id, 'dispatch_note' => 'Tidak boleh'])->assertForbidden();
        $this->actingAs($secretary)->get(route('reports.show', $otherReport))->assertOk();
    }

    public function test_resident_service_request_goes_to_department_first_and_returns_to_secretary_for_review(): void
    {
        Notification::fake();
        $resident = $this->userWithRole('warga', ['reports.create', 'reports.respond'], ['verification_status' => 'approved']);
        $secretary = $this->userWithRole('sekdes', ['reports.view_all', 'reports.review', 'reports.dispatch', 'reports.respond']);
        $device = $this->userWithRole('perangkat', ['assignments.view_own', 'assignments.accept', 'assignments.submit_result']);
        $department = OfficialDepartment::query()->create(['name' => 'Pelayanan', 'slug' => 'pelayanan', 'is_active' => true]);
        $device->villageOfficial()->create(['department_id' => $department->id, 'position' => 'Petugas pelayanan']);
        $service = PublicService::query()->create(['department_id' => $department->id, 'name' => 'Surat keterangan domisili', 'slug' => 'surat-domisili', 'is_active' => true]);
        $category = ReportCategory::query()->create(['name' => 'Pelayanan', 'slug' => 'pelayanan', 'is_active' => true]);

        $this->actingAs($resident)->post(route('reports.store'), [
            'category_id' => $category->id,
            'service_id' => $service->id,
            'title' => 'Surat keterangan domisili',
            'description' => 'Mohon dibuatkan surat keterangan domisili.',
            'priority' => 'normal',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $report = Report::query()->sole();
        $assignment = $report->currentAssignment;
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'public_service_id' => $service->id,
            'status' => 'assigned',
        ]);
        $this->assertDatabaseHas('report_assignments', [
            'id' => $assignment->id,
            'dispatched_by' => null,
            'assigned_to' => $device->id,
            'department_id' => $department->id,
            'is_automatic' => true,
            'status' => 'assigned',
        ]);
        Notification::assertSentTo($device, ReportUpdated::class);
        Notification::assertNotSentTo($secretary, ReportUpdated::class);

        $this->actingAs($secretary)->get(route('reports.show', $report))->assertOk()
            ->assertSee('Dikirim langsung oleh sistem')
            ->assertSee('hasilnya kepada Sekdes');
        $this->actingAs($device)->patch(route('assignments.accept', $assignment))->assertSessionHasNoErrors();
        $this->post(route('assignments.result', $assignment), ['body' => 'Surat telah disiapkan untuk ditinjau Sekdes.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'awaiting_secretary_review']);
        Notification::assertSentTo($secretary, ReportUpdated::class);

        $this->actingAs($secretary)->patch(route('reports.transition', $report), ['status' => 'completed', 'note' => 'Surat selesai dan diverifikasi.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'status' => 'completed']);
    }

    public function test_service_request_requires_an_active_service_and_correct_report_category(): void
    {
        $resident = $this->userWithRole('warga', ['reports.create'], ['verification_status' => 'approved']);
        $category = ReportCategory::query()->create(['name' => 'Pelayanan', 'slug' => 'pelayanan', 'is_active' => true]);

        $this->actingAs($resident)->from(route('reports.create'))->post(route('reports.store'), [
            'category_id' => $category->id,
            'title' => 'Permohonan surat',
            'description' => 'Mohon dibuatkan surat.',
            'priority' => 'normal',
        ])->assertSessionHasErrors(['service_id']);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_admin_maintains_departments_and_role_permission_while_secretary_configures_report_categories(): void
    {
        $admin = $this->userWithRole('admin_utama', ['officials.manage', 'roles.manage', 'cms.manage']);
        $secretary = $this->userWithRole('sekdes', ['reports.categories.manage']);
        $department = OfficialDepartment::query()->create(['name' => 'Pelayanan', 'slug' => 'pelayanan', 'is_active' => true]);
        $category = ReportCategory::query()->create(['name' => 'Pengaduan', 'slug' => 'pengaduan', 'is_active' => true]);

        $this->actingAs($admin)->post(route('departments.store'), ['name' => 'Pemberdayaan masyarakat', 'description' => 'Bidang pemberdayaan.'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('official_departments', ['slug' => 'pemberdayaan-masyarakat', 'is_active' => true]);
        $this->actingAs($secretary)->post(route('departments.store'), ['name' => 'Tidak diizinkan'])
            ->assertForbidden();

        $this->actingAs($secretary)->patch(route('report-categories.update', $category), [
            'name' => 'Pengaduan warga',
            'default_department_slug' => $department->slug,
            'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('report_categories', [
            'id' => $category->id,
            'name' => 'Pengaduan warga',
            'default_department_slug' => $department->slug,
        ]);
        $this->actingAs($admin)->patch(route('report-categories.update', $category), [
            'name' => 'Tidak diizinkan',
            'default_department_slug' => $department->slug,
            'is_active' => '1',
        ])->assertForbidden();

        $this->actingAs($admin)->patch(route('roles.secretary-cms.update'), ['enabled' => '1'])->assertSessionHasNoErrors();
        $sekdesRole = Role::query()->where('slug', 'sekdes')->firstOrFail();
        $this->assertTrue($sekdesRole->permissions()->where('slug', 'cms.manage')->exists());
        $this->assertFalse($sekdesRole->permissions()->where('slug', 'umkm.manage')->exists());
    }

    /** @param array<int, string> $permissionSlugs @param array<string, mixed> $attributes */
    private function userWithRole(string $roleSlug, array $permissionSlugs, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate(['slug' => $roleSlug], ['name' => $roleSlug, 'is_system' => true]);
        $permissions = collect($permissionSlugs)->map(fn (string $slug): Permission => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'module' => explode('.', $slug)[0]],
        ));
        $role->permissions()->syncWithoutDetaching($permissions->pluck('id')->all());

        $user = User::factory()->create($attributes);
        $user->roles()->attach($role->id);

        return $user->refresh();
    }

    /** @return array<string, mixed> */
    private function reportAttributes(User $reporter, ReportCategory $category, string $title = 'Laporan uji'): array
    {
        return [
            'reference_number' => 'RPT-'.strtoupper((string) str()->ulid()),
            'reporter_id' => $reporter->id,
            'category_id' => $category->id,
            'source_role' => 'warga',
            'title' => $title,
            'description' => 'Uraian laporan untuk pengujian akses.',
            'status' => 'pending_review',
            'priority' => 'normal',
            'submitted_at' => now(),
        ];
    }
}
