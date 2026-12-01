<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ترقية تشغيلية تدريجية: لا تحذف بيانات ولا تعيد تهيئة. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instruments', function (Blueprint $t) {
            $t->text('description')->nullable()->after('name');
            // interest | club_needs | performance | local | external
            $t->string('category', 24)->default('local')->after('kind');
        });
        Schema::table('instrument_versions', function (Blueprint $t) {
            $t->json('config')->nullable(); // تعليمات، تسميات المقياس، تأملات، عبارات النتيجة
        });
        Schema::table('instrument_items', function (Blueprint $t) {
            $t->string('code', 12)->nullable(); // M1…؛ لا يُعرض للمستفيد
        });
        Schema::table('attempts', function (Blueprint $t) {
            $t->json('meta')->nullable(); // ترتيب العرض المحفوظ + إجابات التأمل
            $t->string('review_status', 24)->default('auto'); // auto | reviewed
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
        });
        Schema::create('instrument_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $t->foreignId('track_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('cohort_id')->nullable()->constrained()->cascadeOnDelete();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('bank_questions', function (Blueprint $t) {
            $t->id();
            $t->string('lesson_key', 48)->nullable()->index();
            $t->string('topic', 80)->nullable();
            $t->text('text');
            $t->json('options');
            $t->string('correct_key', 16);
            $t->text('explanation');
            $t->string('source', 200)->nullable();
            $t->string('difficulty', 12)->default('medium');
            $t->string('status', 16)->default('published'); // draft | published | archived
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::table('quizzes', function (Blueprint $t) {
            $t->string('mode', 12)->default('fixed');          // fixed | bank
            $t->unsignedInteger('pick_count')->nullable();
            $t->json('pool_lessons')->nullable();
            $t->boolean('practice_enabled')->default(true);
            $t->text('description')->nullable();
        });

        Schema::table('content_units', function (Blueprint $t) {
            $t->text('example')->nullable();
            $t->unsignedInteger('lesson_no')->nullable();
            $t->boolean('is_public')->default(true);
        });
        Schema::table('role_cards', function (Blueprint $t) {
            $t->json('observation_items')->nullable(); // أرقام بنود بطاقة الملاحظة المرتبطة بالدور
        });

        Schema::create('observation_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('evaluator_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            $t->foreignId('role_card_id')->nullable()->constrained('role_cards')->nullOnDelete();
            $t->foreignId('instrument_version_id')->nullable()->constrained('instrument_versions')->nullOnDelete();
            $t->string('task_title');
            $t->date('evaluated_on');
            $t->json('ratings');            // {itemId: {score: 1..4|null, evidence: text}}
            $t->text('beneficiary_opinion')->nullable();
            $t->timestamp('beneficiary_opinion_at')->nullable();
            $t->text('next_step')->nullable();
            $t->timestamps();
            $t->index(['subject_id', 'evaluated_on']);
        });

        Schema::create('club_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assessed_by')->constrained('users');
            $t->foreignId('instrument_version_id')->nullable()->constrained('instrument_versions')->nullOnDelete();
            $t->date('assessed_on');
            $t->json('answers');
            $t->json('evidence_notes')->nullable(); // وصف الشواهد لكل محور
            $t->json('result');                      // مجموع كل محور (0..4) كما أجاب المسؤول
            $t->string('status', 16)->default('submitted'); // submitted | reviewed
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
        });
        Schema::create('club_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->constrained()->cascadeOnDelete();
            $t->foreignId('assessment_id')->nullable()->constrained('club_assessments')->nullOnDelete();
            $t->string('axis', 24)->nullable();
            $t->string('title');
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('due_on')->nullable();
            $t->string('status', 12)->default('open'); // open | doing | done
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::table('clubs', function (Blueprint $t) {
            $t->string('region', 80)->nullable();
            $t->string('district', 80)->nullable();
            $t->string('age_group', 60)->nullable();
            $t->string('target_group', 120)->nullable();
            $t->string('activity_field', 120)->nullable();
            $t->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('competition_challenges', function (Blueprint $t) {
            $t->json('rubric')->nullable();       // [{key,label,max}]
            $t->text('instructions')->nullable();
        });
        Schema::table('competition_entries', function (Blueprint $t) {
            $t->text('body')->nullable();
            $t->foreignId('file_id')->nullable()->constrained('private_files')->nullOnDelete();
            $t->json('rubric_scores')->nullable();
            $t->unsignedInteger('score')->nullable();
            $t->text('feedback')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
        });
        Schema::table('method_sources', function (Blueprint $t) {
            $t->date('accessed_on')->nullable();
            // read | partial | login_required | unavailable
            $t->string('access_status', 24)->nullable();
        });
    }

    public function down(): void
    {
        // الترقية أمامية في الإنتاج؛ التراجع (للاختبارات فقط) يحذف الجداول المضافة حتى تعمل مهاجرات الأساس
        foreach (['club_actions', 'club_assessments', 'observation_cards', 'bank_questions', 'instrument_assignments'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
