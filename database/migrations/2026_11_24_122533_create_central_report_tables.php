<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('report_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('default_department_slug')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('report_categories')->restrictOnDelete();
            $table->string('source_role')->index();
            $table->string('title');
            $table->longText('description');
            $table->string('status')->default('pending_review')->index();
            $table->string('priority')->default('normal')->index();
            $table->foreignId('current_assignment_id')->nullable()->index();
            $table->timestamp('submitted_at')->useCurrent()->index();
            $table->timestamp('followed_up_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'category_id', 'submitted_at']);
            $table->index(['reporter_id', 'submitted_at']);
        });

        Schema::create('report_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dispatched_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('official_departments')->nullOnDelete();
            $table->text('dispatch_note');
            $table->string('status')->default('assigned')->index();
            $table->timestamp('dispatched_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('result_submitted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['assigned_to', 'status', 'dispatched_at']);
            $table->index(['report_id', 'dispatched_at']);
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->foreign('current_assignment_id')->references('id')->on('report_assignments')->nullOnDelete();
        });

        Schema::create('report_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->nullable()->constrained('report_assignments')->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('kind')->default('comment')->index();
            $table->string('visibility')->default('public')->index();
            $table->longText('body');
            $table->timestamps();
        });

        Schema::create('report_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('response_id')->nullable()->constrained('report_responses')->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('disk')->default('private');
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('report_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['report_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_status_histories');
        Schema::dropIfExists('report_attachments');
        Schema::dropIfExists('report_responses');
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropForeign(['current_assignment_id']);
        });
        Schema::dropIfExists('report_assignments');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('report_categories');
    }
};
