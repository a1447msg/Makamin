<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QROutputInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function setup(Request $request)
    {
        $u = $request->user();
        $g = new Google2FA();
        if (! $u->two_factor_secret || $u->two_factor_confirmed_at) {
            if (! $u->two_factor_confirmed_at) {
                $u->forceFill(['two_factor_secret' => Crypt::encryptString($g->generateSecretKey())])->save();
            }
        }
        $secret = $u->two_factor_confirmed_at ? null : Crypt::decryptString($u->two_factor_secret);
        $svg = null;
        if ($secret) {
            $uri = $g->getQRCodeUrl(config('makamin.name_en'), $u->email, $secret);
            $svg = (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'addQuietzone' => true])))->render($uri);
        }

        return Inertia::render('Auth/TwoFactorSetup', ['enabled' => (bool) $u->two_factor_confirmed_at, 'secret' => $secret, 'qr' => $svg]);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $u = $request->user();
        $ok = $u->two_factor_secret && (new Google2FA())->verifyKey(Crypt::decryptString($u->two_factor_secret), $request->code);
        if (! $ok) {
            return back()->withErrors(['code' => 'الرمز غير صحيح.']);
        }
        $u->forceFill(['two_factor_confirmed_at' => now()])->save();
        session(['two_factor_passed' => true]);
        Audit::log($u, 'mfa.enable');

        return redirect()->route('dashboard')->with('success', 'تم تفعيل المصادقة الثنائية.');
    }

    public function challenge()
    {
        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $u = $request->user();
        $key = '2fa:'.$u->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'محاولات كثيرة، حاول لاحقًا.']);
        }
        if (! (new Google2FA())->verifyKey(Crypt::decryptString($u->two_factor_secret), $request->code)) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'الرمز غير صحيح.']);
        }
        RateLimiter::clear($key);
        session(['two_factor_passed' => true]);

        return redirect()->intended(route('dashboard'));
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => 'required']);
        $u = $request->user();
        if (! Hash::check($request->password, $u->password)) {
            return back()->withErrors(['password' => 'كلمة المرور غير صحيحة.']);
        }
        $u->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        Audit::log($u, 'mfa.disable');

        return back()->with('success', 'تم تعطيل المصادقة الثنائية.');
    }
}
