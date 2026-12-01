<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('key', 48);
            $t->string('name');
            $t->text('purpose')->nullable();
            $t->json('duties')->nullable();
            $t->json('outputs')->nullable();
            $t->json('skills')->nullable();
            $t->string('time_estimate')->nullable();
            $t->text('authority')->nullable();
            $t->string('supervisor')->nullable();
            $t->text('success_criteria')->nullable();
            $t->text('support')->nullable();
            $t->text('guidance')->nullable(); // ارتباط إرشادي بنمط معين وليس شرط استبعاد
            $t->boolean('is_seed')->default(false);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
            $t->unique(['club_id', 'key']);
        });

        Schema::create('role_trials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_card_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            // proposed | consent_pending | in_progress | completed | declined | withdrawn
            $t->string('status', 24)->default('proposed');
            $t->string('readiness_label', 40)->nullable(); // مناسب للتجربة | يحتاج دليلًا إضافيًا | متطلبات الدور غير مكتملة
            $t->text('recommendation')->nullable();
            $t->text('decision_reason')->nullable();
            $t->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('authorized_at')->nullable();
            $t->timestamp('beneficiary_consent_at')->nullable();
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->string('success_criteria')->nullable();
            $t->string('outcome', 24)->nullable(); // confirmed | adjusted | try_alternative
            $t->timestamps();
            $t->index(['club_id', 'status']);
        });

        Schema::create('role_trial_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_trial_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('day'); // 30 | 60 | 90
            $t->date('due_on');
            $t->timestamp('completed_at')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedTinyInteger('satisfaction')->nullable(); // 1-5
            $t->boolean('criteria_met')->nullable();
            $t->timestamps();
            $t->unique(['role_trial_id', 'day']);
        });

        Schema::create('development_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->string('goal');
            $t->foreignId('target_role_card_id')->nullable()->constrained('role_cards')->nullOnDelete();
            $t->json('skills')->nullable();
            $t->json('readings')->nullable();
            $t->json('relationships')->nullable();
            $t->json('experts')->nullable();
            $t->text('practice')->nullable();
            $t->date('due_on')->nullable();
            $t->string('indicator')->nullable();
            $t->text('mentor_review')->nullable();
            $t->foreignId('mentor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('status', 16)->default('draft'); // draft | active | reviewed
            $t->timestamps();
        });

        Schema::create('personal_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->json('content'); // الاستعدادات، الشواهد، ما يطلبه الآخرون ...
            $t->timestamps();
            $t->unique('user_id');
        });

        Schema::create('team_maps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->json('rows'); // العضو، الدور، الشواهد، المهارات، الوقت، المهمة، التطوير
            $t->timestamps();
            $t->unique('club_id');
        });

        Schema::create('certificate_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 48)->unique();
            $t->string('kind', 24); // discovery | program | role_trial
            $t->string('title');
            $t->text('body_text');
            $t->string('issuer_name');
            $t->json('signatories')->nullable();
            $t->json('conditions')->nullable(); // شروط الإصدار
            $t->unsignedInteger('version')->default(1);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('certificates', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('template_id')->constrained('certificate_templates');
            $t->json('snapshot'); // نص القالب والاسم والموقعون وقت الإصدار
            $t->string('display_name');
            $t->string('issue_key', 80)->unique(); // يمنع الإصدار المكرر
            $t->string('status', 12)->default('valid'); // valid | revoked
            $t->timestamp('issued_at');
            $t->timestamp('revoked_at')->nullable();
            $t->string('revoke_reason')->nullable();
            $t->foreignId('supersedes_id')->nullable()->constrained('certificates')->nullOnDelete();
            $t->boolean('full_name_public')->default(false);
            $t->timestamps();
        });

        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->json('snapshot');
            $t->string('status', 16)->default('draft'); // draft | reviewed
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('share_token_hash', 64)->nullable()->unique();
            $t->json('share_fields')->nullable();
            $t->timestamp('share_expires_at')->nullable();
            $t->timestamp('share_revoked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reports','certificates','certificate_templates','team_maps','personal_cards','development_plans','role_trial_followups','role_trials','role_cards'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
