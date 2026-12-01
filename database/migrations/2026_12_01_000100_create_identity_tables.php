<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->string('slug')->unique();
            $t->json('settings')->nullable();
            $t->timestamps();
        });

        Schema::create('clubs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('association_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('city')->nullable();
            $t->boolean('is_demo')->default(false);
            $t->string('status', 24)->default('active');
            $t->json('settings')->nullable();
            $t->timestamps();
        });

        // العضوية: دور داخل نادٍ (club_id) أو دور عام على مستوى الجمعية (club_id = null)
        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('club_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('role', 32);
            $t->string('status', 24)->default('active');
            $t->timestamps();
            $t->unique(['user_id', 'club_id', 'role']);
            $t->index(['club_id', 'role']);
        });

        Schema::create('guardian_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('minor_id')->constrained('users')->cascadeOnDelete();
            $t->string('status', 24)->default('pending'); // pending | verified | revoked
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
            $t->unique(['guardian_id', 'minor_id']);
        });

        Schema::create('consents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            // participation | certificate_publish | story_publish | ai_processing | data_use | leaderboard
            $t->string('type', 40);
            $t->string('version', 24)->default('1');
            $t->boolean('granted')->default(true);
            $t->timestamp('granted_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'type']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('action', 64)->index();
            $t->string('subject_type', 64)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('private_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('club_id')->nullable()->index();
            $t->string('purpose', 40); // task_evidence | imported_result | attachment
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });

        Schema::create('site_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->json('blocks')->nullable();   // أقسام قابلة للترتيب والإظهار
            $t->boolean('published')->default(true);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        foreach (['app_notifications','site_settings','site_pages','private_files','audit_logs','consents','guardian_links','memberships','clubs','associations'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
