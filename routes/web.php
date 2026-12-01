<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\MentorController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TrialController;
use Illuminate\Support\Facades\Route;

// ---- عام ----
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/tracks', [PublicController::class, 'tracks'])->name('tracks');
Route::get('/library', [PublicController::class, 'library'])->name('library');
Route::get('/library/{key}', [PublicController::class, 'lesson'])->name('library.show');
Route::get('/sources', [PublicController::class, 'sources'])->name('sources');
Route::get('/verify', [PublicController::class, 'verifyForm'])->name('verify');
Route::get('/verify/{code}', [PublicController::class, 'verify'])->name('verify.show');
Route::get('/qr/{code}.svg', [PublicController::class, 'qr'])->name('qr');
Route::get('/share/{token}', [PublicController::class, 'share'])->name('share.show');
Route::get('/_cron/{token}', [PublicController::class, 'cron'])->middleware('throttle:10,1');
Route::get('/{slug}', [PublicController::class, 'show'])->whereIn('slug', ['about', 'methodology', 'help', 'privacy', 'terms', 'accessibility'])->name('page');

// ---- مصادقة ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});
Route::get('/invite/{token}', [AuthController::class, 'showInvite'])->name('invite.show');
Route::post('/invite/{token}', [AuthController::class, 'acceptInvite'])->middleware('throttle:10,1')->name('invite.accept');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])->middleware('signed')->name('verification.verify');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::post('/email/resend', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
});

Route::middleware(['auth', 'mfa'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/files/{file}', [FileController::class, 'show'])->middleware('signed')->name('files.show');
    Route::post('/files', [FileController::class, 'upload'])->middleware('throttle:30,1')->name('files.upload');

    // ---- المستفيد ----
    Route::middleware('verified')->group(function () {
        Route::get('/journey', [JourneyController::class, 'index'])->name('journey');
        Route::get('/journey/registration', [JourneyController::class, 'registration'])->name('registration');
        Route::post('/journey/registration/draft', [JourneyController::class, 'saveDraft'])->name('registration.draft');
        Route::post('/journey/registration/submit', [JourneyController::class, 'submitRegistration'])->name('registration.submit');
        Route::get('/card', [JourneyController::class, 'card'])->name('card');
        Route::post('/card', [JourneyController::class, 'saveCard']);
        Route::get('/learn', [JourneyController::class, 'learn'])->name('learn');
        Route::get('/learn/{key}', [JourneyController::class, 'unit'])->name('learn.show');
        Route::post('/learn/{key}/complete', [JourneyController::class, 'completeUnit'])->name('learn.complete');
        Route::get('/quizzes/{key}', [JourneyController::class, 'quiz'])->name('quiz.show');
        Route::post('/quizzes/{key}', [JourneyController::class, 'submitQuiz'])->name('quiz.submit');
        Route::get('/instruments/{key}', [JourneyController::class, 'instrument'])->name('instrument.show');
        Route::post('/instruments/{key}/start', [JourneyController::class, 'startInstrument'])->name('instrument.start');
        Route::post('/attempts/{attempt}/autosave', [JourneyController::class, 'autosave'])->name('attempt.autosave');
        Route::get('/attempts/{attempt}/review', [JourneyController::class, 'reviewAttempt'])->name('attempt.review');
        Route::post('/attempts/{attempt}/submit', [JourneyController::class, 'submitAttempt'])->name('attempt.submit');
        Route::get('/results', [JourneyController::class, 'results'])->name('results');
        Route::post('/results', [JourneyController::class, 'storeResult']);
        Route::get('/evidence', [JourneyController::class, 'evidence'])->name('evidence');
        Route::post('/evidence/observation', [JourneyController::class, 'storeObservation'])->name('evidence.observation');
        Route::get('/tasks', [JourneyController::class, 'tasks'])->name('tasks');
        Route::get('/tasks/{key}', [JourneyController::class, 'task'])->name('tasks.show');
        Route::post('/tasks/{key}', [JourneyController::class, 'submitTask'])->name('tasks.submit');
        Route::get('/plan', [JourneyController::class, 'plan'])->name('plan');
        Route::post('/plan', [JourneyController::class, 'savePlan']);
        Route::get('/trials', [TrialController::class, 'index'])->name('trials');
        Route::post('/trials/{trial}/respond', [TrialController::class, 'respond'])->name('trials.respond');
        Route::get('/certificates', [JourneyController::class, 'certificates'])->name('certificates');
        Route::post('/certificates/issue/{key}', [JourneyController::class, 'issueCertificate'])->name('certificates.issue');
        Route::get('/certificates/{code}/pdf', [JourneyController::class, 'certificatePdf'])->name('certificates.pdf');
        Route::post('/certificates/{code}/public', [JourneyController::class, 'toggleCertificatePublic'])->name('certificates.public');
        Route::get('/report', [JourneyController::class, 'report'])->name('report');
        Route::post('/report/build', [JourneyController::class, 'buildReport'])->name('report.build');
        Route::get('/report/pdf', [JourneyController::class, 'reportPdf'])->name('report.pdf');
        Route::post('/report/share', [JourneyController::class, 'shareReport'])->name('report.share');
        Route::delete('/report/share', [JourneyController::class, 'revokeShare'])->name('report.share.revoke');
        Route::get('/guide', [JourneyController::class, 'guide'])->name('guide');
        Route::post('/guide', [JourneyController::class, 'ask'])->middleware('throttle:20,1');
        Route::get('/competitions', [CompetitionController::class, 'index'])->name('competitions');
        Route::post('/competitions/challenges/{challenge}', [CompetitionController::class, 'submit'])->name('competitions.enter');
        Route::get('/instruments', [JourneyController::class, 'instruments'])->name('instruments');
        Route::post('/attempts/{attempt}/reflect', [JourneyController::class, 'reflect'])->name('attempt.reflect');
        Route::get('/quizzes/{key}/practice', [JourneyController::class, 'practice'])->name('quiz.practice');
        Route::post('/quizzes-practice/check', [JourneyController::class, 'practiceCheck'])->name('quiz.practice.check');
        Route::get('/cards', [CardController::class, 'mine'])->name('cards');
        Route::post('/cards/{card}/opinion', [CardController::class, 'opinion'])->name('cards.opinion');
    });
    Route::get('/settings', [JourneyController::class, 'settings'])->name('settings');
    Route::post('/settings', [JourneyController::class, 'saveSettings']);
    Route::post('/settings/consent', [JourneyController::class, 'saveConsent'])->name('settings.consent');
    Route::post('/settings/password', [JourneyController::class, 'changePassword'])->name('settings.password');
    Route::get('/notifications', [JourneyController::class, 'notifications'])->name('notifications');
    Route::get('/guardian', [GuardianController::class, 'home'])->middleware('role:guardian')->name('guardian.home');

    // ---- مدير النادي ----
    Route::prefix('club')->middleware('role:club_manager,platform_admin')->group(function () {
        Route::get('/', [ClubController::class, 'home'])->name('club.home');
        Route::get('/registrations', [ClubController::class, 'registrations'])->name('club.registrations');
        Route::get('/registrations/{registration}', [ClubController::class, 'registration'])->name('club.registration');
        Route::post('/registrations/{registration}/decide', [ClubController::class, 'decide'])->name('club.decide');
        Route::post('/registrations/{registration}/mentor', [ClubController::class, 'assignMentor'])->name('club.mentor');
        Route::post('/registrations/{registration}/exempt', [ClubController::class, 'exempt'])->name('club.exempt');
        Route::get('/cohorts', [ClubController::class, 'cohorts'])->name('club.cohorts');
        Route::post('/cohorts', [ClubController::class, 'storeCohort']);
        Route::post('/invitations', [ClubController::class, 'storeInvitation'])->name('club.invitations');
        Route::delete('/invitations/{invitation}', [ClubController::class, 'revokeInvitation'])->name('club.invitations.revoke');
        Route::get('/roles', [ClubController::class, 'roles'])->name('club.roles');
        Route::post('/roles/readiness', [ClubController::class, 'readiness'])->name('club.readiness');
        Route::post('/roles/trials', [ClubController::class, 'proposeTrial'])->name('club.trials');
        Route::post('/roles/followups/{followup}', [ClubController::class, 'followup'])->name('club.followup');
        Route::post('/roles/trials/{trial}/close', [ClubController::class, 'closeTrial'])->name('club.trials.close');
        Route::post('/state', [ClubController::class, 'clubState'])->name('club.state');
        Route::get('/profile', [ClubController::class, 'profile'])->name('club.profile');
        Route::post('/profile', [ClubController::class, 'updateProfile']);
        Route::get('/assessments', [ClubController::class, 'assessments'])->name('club.assessments');
        Route::post('/assessments', [ClubController::class, 'storeAssessment']);
        Route::post('/assessments/{assessment}/review', [ClubController::class, 'reviewAssessment'])->name('club.assessments.review');
        Route::post('/assessments/{assessment}/actions', [ClubController::class, 'storeAction'])->name('club.assessments.action');
        Route::post('/actions/{action}', [ClubController::class, 'updateAction'])->name('club.actions.update');
        Route::get('/team-map', [ClubController::class, 'teamMap'])->name('club.teammap');
        Route::post('/team-map', [ClubController::class, 'saveTeamMap']);
    });

    // ---- المرشد / المقيّم ----
    Route::prefix('mentor')->middleware('role:practitioner,task_evaluator')->group(function () {
        Route::get('/', [MentorController::class, 'home'])->name('mentor.home');
        Route::get('/cases/{id}', [MentorController::class, 'show'])->name('mentor.case');
        Route::post('/cases/{id}/results/{result}', [MentorController::class, 'reviewResult'])->name('mentor.result');
        Route::post('/cases/{id}/observations', [MentorController::class, 'addObservation'])->name('mentor.observation');
        Route::post('/cases/{id}/evidence', [MentorController::class, 'addEvidence'])->name('mentor.evidence');
        Route::post('/cases/{id}/tasks/{submission}', [MentorController::class, 'reviewTask'])->name('mentor.task');
        Route::post('/cases/{id}/plan', [MentorController::class, 'reviewPlan'])->name('mentor.plan');
        Route::post('/cases/{id}/review', [MentorController::class, 'completeReview'])->name('mentor.review');
        Route::get('/cases/{id}/card', [CardController::class, 'create'])->name('mentor.card');
        Route::post('/cases/{id}/card', [CardController::class, 'store']);
    });

    // ---- الجمعية ----
    Route::prefix('admin')->middleware('role:platform_admin,methodology_officer,content_editor,tech_support')->group(function () {
        Route::get('/', [AdminController::class, 'home'])->name('admin.home');
        // ---- تشغيل البرنامج ----
        Route::get('/clubs', [ProgramController::class, 'clubs'])->name('admin.clubs');
        Route::get('/clubs/{club}', [ProgramController::class, 'clubShow'])->name('admin.clubs.show');
        Route::post('/clubs', [ProgramController::class, 'clubSave'])->name('admin.clubs.create');
        Route::post('/clubs/{club}', [ProgramController::class, 'clubSave'])->name('admin.clubs.update');
        Route::get('/cohorts', [ProgramController::class, 'cohorts'])->name('admin.cohorts');
        Route::post('/cohorts', [ProgramController::class, 'cohortSave'])->name('admin.cohorts.create');
        Route::post('/cohorts/{cohort}', [ProgramController::class, 'cohortSave'])->name('admin.cohorts.update');
        Route::get('/participants', [ProgramController::class, 'participants'])->name('admin.participants');
        Route::post('/instruments/{instrument}/update', [ProgramController::class, 'instrumentSave'])->name('admin.instruments.update');
        Route::post('/instruments/{instrument}/assign', [ProgramController::class, 'assign'])->name('admin.instruments.assign');
        Route::delete('/assignments/{assignment}', [ProgramController::class, 'unassign'])->name('admin.instruments.unassign');
        Route::get('/instrument-versions/{version}/preview', [ProgramController::class, 'preview'])->name('admin.instruments.preview');
        Route::post('/instrument-versions/{version}/preview', [ProgramController::class, 'previewScore']);
        Route::get('/instruments/{instrument}/responses', [ProgramController::class, 'responses'])->name('admin.instruments.responses');
        Route::post('/attempts/{attempt}/review', [ProgramController::class, 'reviewAttempt']);
        Route::get('/quiz-attempts', [ProgramController::class, 'quizAttempts'])->name('admin.quiz.attempts');
        Route::get('/competitions', [ProgramController::class, 'competitions'])->name('admin.competitions');
        Route::post('/competitions', [ProgramController::class, 'competitionSave'])->name('admin.competitions.create');
        Route::post('/competitions/{competition}', [ProgramController::class, 'competitionSave'])->name('admin.competitions.update');
        Route::post('/competitions/{competition}/challenges', [ProgramController::class, 'challengeSave'])->name('admin.challenges.create');
        Route::post('/competitions/{competition}/challenges/{challenge}', [ProgramController::class, 'challengeSave'])->name('admin.challenges.update');
        Route::post('/entries/{entry}/grade', [ProgramController::class, 'entryReview'])->name('admin.entries.grade');
        Route::get('/tasks', [ProgramController::class, 'tasksQueue'])->name('admin.tasks');
        Route::get('/results', [ProgramController::class, 'results'])->name('admin.results');
        Route::get('/plans', [ProgramController::class, 'plans'])->name('admin.plans');
        Route::get('/users', [AdminController::class, 'users'])->name('admin.users');
        Route::post('/users/invite', [AdminController::class, 'inviteStaff'])->name('admin.users.invite');
        Route::delete('/memberships/{membership}', [AdminController::class, 'removeMembership'])->name('admin.memberships.remove');
        Route::post('/users/{user}/toggle', [AdminController::class, 'toggleActive'])->name('admin.users.toggle');
        Route::post('/guardians', [AdminController::class, 'linkGuardian'])->name('admin.guardians');
        Route::get('/forms', [AdminController::class, 'forms'])->name('admin.forms');
        Route::post('/forms', [AdminController::class, 'createForm']);
        Route::get('/forms/{form}', [AdminController::class, 'editForm'])->name('admin.forms.edit');
        Route::post('/forms/{form}/draft', [AdminController::class, 'saveFormDraft'])->name('admin.forms.draft');
        Route::post('/forms/{form}/publish', [AdminController::class, 'publishForm'])->name('admin.forms.publish');
        Route::get('/tracks', [AdminController::class, 'tracks'])->name('admin.tracks');
        Route::get('/tracks/{track}', [AdminController::class, 'editTrack'])->name('admin.tracks.edit');
        Route::post('/track-versions/{version}/stages', [AdminController::class, 'saveStages'])->name('admin.tracks.stages');
        Route::post('/track-versions/{version}/publish', [AdminController::class, 'publishTrack'])->name('admin.tracks.publish');
        Route::post('/track-versions/{version}/migrate', [AdminController::class, 'migrateTrack'])->name('admin.tracks.migrate');
        Route::get('/instruments', [AdminController::class, 'instruments'])->name('admin.instruments');
        Route::post('/instruments', [AdminController::class, 'createInstrument']);
        Route::post('/instruments/{instrument}/new-version', [AdminController::class, 'newVersion'])->name('admin.instruments.new');
        Route::post('/instruments/{instrument}/official', [AdminController::class, 'setOfficial'])->name('admin.instruments.official');
        Route::get('/instrument-versions/{version}', [AdminController::class, 'editVersion'])->name('admin.instruments.version');
        Route::post('/instrument-versions/{version}', [AdminController::class, 'saveVersion']);
        Route::post('/instrument-versions/{version}/approve', [AdminController::class, 'approveVersion'])->name('admin.instruments.approve');
        Route::post('/instrument-versions/{version}/publish', [AdminController::class, 'publishVersion'])->name('admin.instruments.publish');
        Route::get('/certificates', [AdminController::class, 'certificates'])->name('admin.certificates');
        Route::post('/certificates/{certificate}/revoke', [AdminController::class, 'revokeCertificate'])->name('admin.certificates.revoke');
        Route::post('/certificates/{certificate}/reissue', [AdminController::class, 'reissueCertificate'])->name('admin.certificates.reissue');
        Route::get('/entries', [AdminController::class, 'entries'])->name('admin.entries');
        Route::post('/entries/{entry}', [AdminController::class, 'reviewEntry'])->name('admin.entries.review');
        Route::post('/badges/award', [AdminController::class, 'awardBadge'])->name('admin.badges.award');
        Route::get('/metrics', [AdminController::class, 'metrics'])->name('admin.metrics');
        Route::get('/health', [AdminController::class, 'health'])->name('admin.health');
        Route::get('/audit', [AdminController::class, 'audit'])->name('admin.audit');
        Route::get('/integrations', [AdminController::class, 'integrations'])->name('admin.integrations');
        Route::get('/backups', [AdminController::class, 'backups'])->name('admin.backups');
        Route::post('/backups', [AdminController::class, 'runBackup']);
        Route::get('/r/{key}', [ResourceController::class, 'index'])->name('admin.resource');
        Route::post('/r/{key}', [ResourceController::class, 'store']);
        Route::put('/r/{key}/{id}', [ResourceController::class, 'update']);
        Route::delete('/r/{key}/{id}', [ResourceController::class, 'destroy']);
    });
});
