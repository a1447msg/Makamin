<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruments', function (Blueprint $t) {
            $t->id();
            $t->string('key', 48)->unique();
            $t->string('name');
            // external | licensed | local_exploratory
            $t->string('kind', 24);
            $t->boolean('is_official')->default(false);
            $t->string('audience', 64)->nullable();
            $t->text('source_note')->nullable();
            $t->text('rights_note')->nullable();
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->timestamps();
        });

        Schema::create('instrument_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 16)->default('draft'); // draft | in_review | approved | published | archived
            $t->boolean('is_synthetic')->default(false); // نموذج تصحيح مصطنع للعرض فقط
            $t->json('scoring_key')->nullable();         // لا يُرسل للمتصفح أبدًا
            $t->json('rules')->nullable();               // التعادل، النقص، الإعادة، التفسير
            $t->json('dimensions')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['instrument_id', 'version']);
        });

        Schema::create('instrument_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instrument_version_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->text('text');
            $t->string('dimension', 32)->nullable();
            $t->boolean('reverse')->default(false);
            $t->json('options'); // [{key,label}]
            $t->timestamps();
        });

        Schema::create('attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('instrument_version_id')->constrained('instrument_versions');
            $t->string('status', 16)->default('in_progress'); // in_progress | submitted
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->json('answers')->nullable();
            $t->json('key_snapshot')->nullable();   // نسخة المفتاح وقت التأكيد
            $t->json('result')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'instrument_version_id']);
        });

        Schema::create('imported_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source');
            $t->date('performed_on')->nullable();
            $t->string('version_label')->nullable();
            $t->text('result_text')->nullable();
            $t->json('result')->nullable();
            $t->foreignId('file_id')->nullable()->constrained('private_files')->nullOnDelete();
            // submitted_by_user | reviewed_by_practitioner | needs_completion
            $t->string('review_status', 32)->default('submitted_by_user');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('observations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('observer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('club_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 16)->default('self'); // self | observer | practitioner
            $t->date('observed_on');
            $t->string('context');
            $t->string('task')->nullable();
            $t->text('event_description');           // ما حدث فعلًا
            $t->string('witness')->nullable();
            $t->text('interpretation')->nullable();  // تفسير الملاحظ منفصلًا عن الواقعة
            $t->text('supports')->nullable();
            $t->text('contradicts')->nullable();
            $t->text('next_step')->nullable();
            $t->timestamps();
            $t->index(['subject_id', 'observed_on']);
        });

        Schema::create('evidence_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            // self_info | practitioner_note | performance | ai_draft
            $t->string('type', 24);
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('stance', 12)->default('supports'); // supports | contradicts | neutral
            $t->string('source_type', 32)->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['user_id', 'type']);
        });

        Schema::create('method_sources', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('owner')->nullable();
            $t->string('url')->nullable();
            $t->string('kind', 24)->default('reference'); // reference | local_content | gap
            $t->string('approval_status', 24)->default('pending'); // pending | approved | rejected
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['method_sources','evidence_items','observations','imported_results','attempts','instrument_items','instrument_versions','instruments'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
