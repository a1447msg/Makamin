<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('title');
            $t->text('rules')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('max_attempts')->default(1);
            $t->boolean('leaderboard_enabled')->default(false);
            $t->string('tiebreak', 24)->default('earliest'); // earliest | shared
            $t->string('status', 16)->default('draft');
            $t->timestamps();
        });

        Schema::create('competition_challenges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->unsignedInteger('points')->default(10);
            $t->boolean('requires_evidence_review')->default(false);
            $t->timestamps();
        });

        Schema::create('competition_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $t->foreignId('challenge_id')->constrained('competition_challenges')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('evidence')->nullable();
            $t->string('status', 16)->default('pending'); // pending | approved | rejected
            $t->timestamps();
            $t->unique(['challenge_id', 'user_id']);
        });

        // سجل النقاط مستقل تمامًا عن نتائج المقاييس
        Schema::create('point_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $t->integer('points');
            $t->string('reason');
            $t->string('idempotency_key', 80)->unique();
            $t->timestamps();
        });

        Schema::create('badges', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40)->unique();
            $t->string('name');
            // application | collaboration | service | persistence | documented_improvement
            $t->string('category', 32);
            $t->text('criteria');
            $t->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $t->string('basis')->nullable();
            $t->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'badge_id']);
        });

        Schema::create('knowledge_sources', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('source_label');
            $t->string('page')->nullable();
            $t->string('version')->nullable();
            $t->string('approval_status', 16)->default('pending'); // pending | approved
            $t->boolean('allowed_for_ai')->default(false);
            $t->longText('body');
            $t->timestamps();
        });

        Schema::create('ai_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('purpose', 40);
            $t->string('input_hash', 64);
            $t->string('status', 16); // answered | refused | unavailable | error
            $t->string('provider', 40)->nullable();
            $t->json('output')->nullable();
            $t->string('error')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('automation_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('name');
            $t->string('event', 40);
            $t->json('conditions')->nullable();
            $t->string('action', 40); // enroll_track | notify | unlock_stage | issue_certificate | open_followup
            $t->json('params')->nullable();
            $t->unsignedInteger('delay_minutes')->default(0);
            $t->unsignedInteger('max_per_subject')->default(1);
            $t->boolean('enabled')->default(true);
            $t->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rule_id')->constrained('automation_rules')->cascadeOnDelete();
            $t->string('subject_key', 80);
            $t->string('status', 16)->default('done'); // done | skipped | failed
            $t->text('log')->nullable();
            $t->timestamp('ran_at');
            $t->timestamps();
            $t->unique(['rule_id', 'subject_key']);
        });
    }

    public function down(): void
    {
        foreach (['automation_runs','automation_rules','ai_requests','knowledge_sources','user_badges','badges','point_ledger','competition_entries','competition_challenges','competitions'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
