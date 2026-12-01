<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_units', function (Blueprint $t) {
            $t->id();
            $t->string('key', 48)->unique();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('title');
            $t->text('objective')->nullable();
            $t->unsignedInteger('minutes')->default(15);
            $t->string('source')->nullable();
            $t->string('rights')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->string('status', 16)->default('draft'); // draft | in_review | published
            $t->string('audience', 24)->default('all');
            $t->string('kind', 16)->default('text');    // text | video | audio | file | link
            $t->longText('body')->nullable();            // محتوى منقّى
            $t->string('media_url')->nullable();
            $t->text('accessibility_alt')->nullable();   // بدائل الوصول
            $t->text('activity_prompt')->nullable();
            $t->json('comprehension')->nullable();       // {question, options, correct}
            $t->string('completion_method', 24)->default('reflection'); // reflection | comprehension | task
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('unit_progress', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('unit_id')->constrained('content_units')->cascadeOnDelete();
            $t->timestamp('opened_at')->nullable();
            $t->text('reflection')->nullable();
            $t->json('answer')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('unit_version')->default(1);
            $t->timestamps();
            $t->unique(['user_id', 'unit_id']);
        });

        Schema::create('quizzes', function (Blueprint $t) {
            $t->id();
            $t->string('key', 48)->unique();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('title');
            $t->unsignedInteger('pass_percent')->default(80); // إعداد تشغيل محلي قابل للتعديل
            $t->unsignedInteger('max_attempts')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->string('status', 16)->default('draft');
            $t->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('position');
            $t->text('text');
            $t->json('options');   // [{key,label}]
            $t->string('correct_key', 16);
            $t->text('explanation');
            $t->string('source')->nullable();
            $t->unsignedInteger('points')->default(1);
            $t->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->json('answers');
            $t->json('snapshot'); // نسخة الأسئلة والمفتاح وقت المحاولة
            $t->unsignedInteger('score');
            $t->unsignedInteger('max_score');
            $t->unsignedInteger('percent');
            $t->unsignedInteger('pass_percent');
            $t->boolean('passed');
            $t->timestamp('submitted_at');
            $t->timestamps();
            $t->index(['user_id', 'quiz_id']);
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->string('key', 48)->unique();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('title');
            $t->text('description');
            $t->json('criteria')->nullable(); // معايير النجاح
            $t->string('kind', 24)->default('applied'); // applied | case_study | role_trial
            $t->timestamps();
        });

        Schema::create('task_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('registration_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            $t->foreignId('evaluator_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('body')->nullable();
            $t->foreignId('file_id')->nullable()->constrained('private_files')->nullOnDelete();
            $t->string('status', 16)->default('submitted'); // submitted | needs_changes | accepted
            $t->text('feedback')->nullable();
            $t->json('criteria_result')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['task_submissions','tasks','quiz_attempts','quiz_questions','quizzes','unit_progress','content_units'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
