<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SihadirUser;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && $user->isSuperAdmin() && ! $request->session()->has('impersonated_school_id')) {
                return redirect()->route('platform.schools.index');
            }
            return redirect()->route('dashboard');
        }

        $schools = School::query()
            ->where('aktif', true)
            ->orderBy('platform', 'desc')
            ->orderBy('nama_sekolah')
            ->get(['id', 'kode', 'nama_sekolah', 'platform']);

        $tenant = app(TenantContext::class)->school();
        $selectedSchoolCode = $request->query('school', old('school_code', $tenant?->kode));

        return view('auth.login', compact('schools', 'selectedSchoolCode'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'school_code' => ['nullable', 'string', 'max:50'],
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $tenant = app(TenantContext::class)->school();
        $schoolCode = trim((string) ($credentials['school_code'] ?? ''));
        if ($schoolCode === '' && $tenant) {
            $schoolCode = (string) $tenant->kode;
        }

        if ($schoolCode === '') {
            return back()->withErrors(['school_code' => 'Kode sekolah wajib diisi.'])->onlyInput('school_code', 'username');
        }

        $school = School::query()
            ->where('kode', $schoolCode)
            ->where('aktif', true)
            ->first();

        if (! $school) {
            return back()->withErrors(['school_code' => 'Kode sekolah tidak ditemukan atau tidak aktif.'])->onlyInput('school_code', 'username');
        }

        $user = SihadirUser::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('username', $credentials['username'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'username' => 'Kode sekolah, username, atau password salah.',
            ])->onlyInput('school_code', 'username');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('tenant_school_id', $school->id);
        $request->session()->forget('impersonated_school_id');

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('platform.schools.index'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
