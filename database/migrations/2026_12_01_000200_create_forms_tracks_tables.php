<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->unique();
            $t->string('name');
            $t->string('audience', 24); // leaders | team | beneficiaries
            $t->text('description')->nullable();
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->timestamps();
        });

        Schema::create('track_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('track_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 16)->default('draft'); // draft | published | archived
            $t->json('config')->nullable(); // المدد التشغيلية الأولية (قابلة للتعديل)
            $t->timestamp('published_at')->nullable();
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['track_id', 'version']);
        });

        Schema::create('stages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('track_version_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->string('key', 48);
            $t->string('name');
            $t->text('description')->nullable();
            $t->unsignedInteger('due_days')->nullable();
            $t->timestamps();
            $t->unique(['track_version_id', 'key']);
        });

        Schema::create('stage_prerequisites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stage_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requires_stage_id')->constrained('stages')->cascadeOnDelete();
            $t->unique(['stage_id', 'requires_stage_id']);
        });

        Schema::create('stage_requirements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stage_id')->constrained()->cascadeOnDelete();
            // lesson | quiz | task | instrument | external_result | observation | reflection | plan | review | role_trial
            $t->string('type', 24);
            $t->string('ref_key', 64)->nullable(); // مفتاح الوحدة/الاختبار/المهمة/الأداة
            $t->string('title');
            $t->json('params')->nullable();
            $t->boolean('required')->default(true);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('forms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('key', 48);
            $t->string('name');
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->timestamps();
            $t->unique(['club_id', 'key']);
        });

        Schema::create('form_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 16)->default('draft');
            $t->json('schema'); // أقسام وحقول وشروط
            $t->timestamp('published_at')->nullable();
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['form_id', 'version']);
        });

        Schema::create('cohorts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->foreignId('track_id')->constrained()->cascadeOnDelete();
            $t->foreignId('form_id')->nullable()->constrained('forms')->nullOnDelete();
            $t->string('name');
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->string('status', 16)->default('open'); // open | closed
            $t->timestamps();
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->string('token_hash', 64)->unique();
            $t->foreignId('club_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('cohort_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('role', 32)->default('beneficiary');
            $t->string('email')->nullable();
            $t->unsignedInteger('max_uses')->default(1);
            $t->unsignedInteger('uses')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cohort_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('track_version_id')->constrained('track_versions');
            $t->foreignId('form_version_id')->nullable()->constrained('form_versions')->nullOnDelete();
            // incomplete | pending_review | accepted | in_progress | needs_completion | awaiting_mentor |
            // completed | role_trial | followup_done | withdrawn
            $t->string('status', 24)->default('incomplete');
            $t->json('draft_data')->nullable();
            $t->json('data')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_reason')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'cohort_id']);
            $t->index(['club_id', 'status']);
        });

        Schema::create('requirement_completions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_id')->constrained('stage_requirements')->cascadeOnDelete();
            $t->string('source_type', 32)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->timestamp('completed_at');
            $t->timestamps();
            $t->unique(['registration_id', 'requirement_id']);
        });

        Schema::create('requirement_exemptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_id')->constrained('stage_requirements')->cascadeOnDelete();
            $t->string('reason');
            $t->foreignId('granted_by')->constrained('users');
            $t->timestamps();
            $t->unique(['registration_id', 'requirement_id']);
        });
    }

    public function down(): void
    {
        foreach (['requirement_exemptions','requirement_completions','registrations','invitations','cohorts','form_versions','forms','stage_requirements','stage_prerequisites','stages','track_versions','tracks'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
