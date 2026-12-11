<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Site;
use App\Models\LoginLog;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    protected function credentials(Request $request) {
        return ['email' => $request->{$this->username()}, 'password' => $request->password, 'active' => 1];
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        $errors = [$this->username() => trans('auth.failed')];

        $user = User::where($this->username(), $request->{$this->username()})->first();

        $reason = 'Invalid credentials';
        if ($user && \Hash::check($request->password, $user->password) && $user->active != 1) {
            $errors = [$this->username() => trans('auth.notactivated')];
            $reason = 'Account not activated';
        }

        LoginLog::create([
            'user_id' => $user->id ?? null,
            'email' => $request->{$this->username()},
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => LoginLog::STATUS_FAILED,
            'reason' => $reason,
        ]);

        if ($request->expectsJson()) {
            return response()->json($errors, 422);
        }
        return redirect()->back()
            ->withInput($request->only($this->username(), 'remember'))
            ->withErrors($errors);
    }

    public function showLoginForm(){
        $sites = Site::all();
        return view('auth.login', compact('sites'));
    }

    protected function authenticated(Request $request, $user)
    {
        $request->session()->push('user.default_site', $request->site_id);

        LoginLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => LoginLog::STATUS_SUCCESS,
            'reason' => null,
        ]);
    }
}
