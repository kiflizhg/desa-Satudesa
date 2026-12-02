<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->foreignId('public_service_id')->nullable()->after('category_id')->constrained('public_services')->nullOnDelete();
        });

        Schema::table('report_assignments', function (Blueprint $table): void {
            $table->foreignId('dispatched_by')->nullable()->change();
            $table->boolean('is_automatic')->default(false)->after('dispatch_note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('report_assignments')->whereNull('dispatched_by')->exists()) {
            throw new RuntimeException('Service assignments use a null dispatcher. Preserve them before attempting this migration rollback.');
        }

        Schema::table('report_assignments', function (Blueprint $table): void {
            $table->dropColumn('is_automatic');
            $table->foreignId('dispatched_by')->nullable(false)->change();
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('public_service_id');
        });
    }
};
