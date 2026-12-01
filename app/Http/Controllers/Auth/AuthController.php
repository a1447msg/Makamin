<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Consent;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Role;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);

            return back()->withErrors(['email' => "محاولات كثيرة. أعد المحاولة بعد {$s} ثانية."]);
        }
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['email' => 'بيانات الدخول غير صحيحة.']);
        }
        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        if (! $user->two_factor_confirmed_at) {
            session(['two_factor_passed' => true]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function dashboard(Request $request)
    {
        $u = $request->user();
        if (Access::isAdmin($u)) {
            return redirect()->route('admin.home');
        }
        if (Access::hasRole($u, Role::CLUB_MANAGER)) {
            return redirect()->route('club.home');
        }
        if (Access::hasRole($u, [Role::PRACTITIONER, Role::EVALUATOR])) {
            return redirect()->route('mentor.home');
        }
        if (Access::hasRole($u, [Role::METHODOLOGY, Role::CONTENT_EDITOR, Role::SUPPORT])) {
            return redirect()->route('admin.home');
        }
        if (Access::hasRole($u, Role::GUARDIAN)) {
            return redirect()->route('guardian.home');
        }

        return redirect()->route('journey');
    }

    // ---- الدعوات والتسجيل ----
    private function findInvitation(string $token): Invitation
    {
        $inv = Invitation::where('token_hash', hash('sha256', $token))->firstOrFail();
        abort_if($inv->revoked_at || ($inv->expires_at && $inv->expires_at->isPast()) || $inv->uses >= $inv->max_uses, 410, 'رابط الدعوة منتهٍ أو مُلغى.');

        return $inv;
    }

    public function showInvite(string $token)
    {
        $inv = $this->findInvitation($token);
        $cohort = $inv->cohort_id ? Cohort::with('track', 'club')->find($inv->cohort_id) : null;

        return Inertia::render('Auth/Invite', [
            'token' => $token,
            'invite' => [
                'club' => $inv->club?->name ?? $cohort?->club?->name, 'cohort' => $cohort?->name, 'track' => $cohort?->track?->name,
                'role' => Role::LABELS[$inv->role] ?? $inv->role, 'email' => $inv->email,
            ],
            'logged_in' => (bool) auth()->user(),
        ]);
    }

    public function acceptInvite(Request $request, string $token)
    {
        $inv = $this->findInvitation($token);
        $user = $request->user();
        if (! $user) {
            $data = $request->validate([
                'name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users,email',
                'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
                'phone' => 'nullable|string|max:32', 'accept_terms' => 'accepted',
            ]);
            if ($inv->email && Str::lower($inv->email) !== Str::lower($data['email'])) {
                return back()->withErrors(['email' => 'هذه الدعوة مخصصة لبريد آخر.']);
            }
            $user = DB::transaction(function () use ($data, $inv) {
                $u = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password'], 'certificate_name' => $data['name']]);
                $this->attach($u, $inv);

                return $u;
            });
            event(new Registered($user));
            Auth::login($user);
            $request->session()->regenerate();
            session(['two_factor_passed' => true]);

            return redirect()->route('journey')->with('success', 'تم إنشاء حسابك. تحقق من بريدك لتفعيله.');
        }
        DB::transaction(fn () => $this->attach($user, $inv));

        return redirect()->route('journey')->with('success', 'تم قبول الدعوة.');
    }

    /** الدعوة تحدد النادي والدور والدفعة. الأدوار الإدارية لا تصدر إلا بدعوة صادرة من مخول. */
    private function attach(User $user, Invitation $inv): void
    {
        $inv->increment('uses');
        $clubId = $inv->club_id ?? ($inv->cohort_id ? Cohort::find($inv->cohort_id)?->club_id : null);
        $global = in_array($inv->role, Role::GLOBAL, true);
        Membership::firstOrCreate(['user_id' => $user->id, 'club_id' => $global ? null : $clubId, 'role' => $inv->role], ['status' => 'active']);
        Access::flush();
        Audit::log($user, 'invitation.accept', $inv, ['role' => $inv->role], $clubId);
    }

    // ---- استعادة كلمة المرور ----
    public function showForgot()
    {
        return Inertia::render('Auth/Forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email')); // لا نكشف وجود الحساب

        return back()->with('success', 'إن كان البريد مسجلًا فسيصلك رابط الاستعادة.');
    }

    public function showReset(Request $request, string $token)
    {
        return Inertia::render('Auth/Reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'تم تغيير كلمة المرور.')
            : back()->withErrors(['email' => 'رابط الاستعادة غير صالح أو منتهٍ.']);
    }

    // ---- التحقق من البريد ----
    public function verifyNotice()
    {
        return Inertia::render('Auth/VerifyEmail');
    }

    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals($hash, sha1($user->getEmailForVerification())), 403);
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('dashboard')->with('success', 'تم التحقق من بريدك الإلكتروني.');
    }

    public function resend(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'أُرسل رابط التحقق.');
    }
}
