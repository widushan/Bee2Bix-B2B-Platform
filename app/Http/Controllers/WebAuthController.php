<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLogin(Request $request): View | RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return redirect()->to($user->dashboardPath());
        }

        return view('welcome', [
            'pageMode' => 'login',
            'authUser' => null,
        ]);
    }

    public function login(Request $request): JsonResponse | RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $this->failedLoginResponse(
                $request,
                'Invalid email address or password. Please try again.',
                422,
            );
        }

        if (! $user->is_active) {
            return $this->failedLoginResponse(
                $request,
                'Your account is currently inactive. Please contact Bee2Bix support.',
                403,
            );
        }

        if ($user->isDistributor()) {
            $distributor = $user->distributor;
            if ($distributor && $distributor->status !== Distributor::STATUS_ACTIVE) {
                return $this->failedLoginResponse(
                    $request,
                    'Your distributor account is currently ' . $distributor->status . '. Please contact Bee2Bix administration.',
                    403,
                );
            }
        }

        if ($user->isSalesRep()) {
            $rep = $user->salesRep;
            if (! $rep || ! $rep->is_active) {
                return $this->failedLoginResponse(
                    $request,
                    'Your sales representative account is currently inactive. Please contact your distributor.',
                    403,
                );
            }

            if (! $rep->distributor || $rep->distributor->status !== Distributor::STATUS_ACTIVE) {
                return $this->failedLoginResponse(
                    $request,
                    'Your distributor account is currently inactive. Please contact Bee2Bix administration.',
                    403,
                );
            }
        }

        Auth::login($user, (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();

        $redirectTo = $user->dashboardPath();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Signed in successfully. Redirecting to your dashboard...',
                'redirect_to' => $redirectTo,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ]);
        }

        return redirect()->to($redirectTo);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function distributorDashboard(Request $request): View | RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isDistributor()) {
            return redirect()->to($user->dashboardPath());
        }

        $distributor = $user->distributor;

        return view('welcome', [
            'pageMode' => 'distributor',
            'authUser' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'businessName' => $distributor?->business_name,
                'distributorCode' => $distributor?->distributor_code,
                'subscriptionPlan' => $distributor?->subscription_plan,
                'industry' => $distributor?->resolved_industry,
            ],
        ]);
    }

    public function shopDashboard(Request $request): View | RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isShopOwner()) {
            return redirect()->to($user->dashboardPath());
        }

        $primaryShop = Shop::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->orderByRaw("CASE WHEN status = 'approved' THEN 0 ELSE 1 END")
            ->first();

        $shopLogoUrl = null;
        if ($primaryShop && filled($primaryShop->shop_logo) && Storage::disk('public')->exists($primaryShop->shop_logo)) {
            $shopLogoUrl = Storage::disk('public')->url($primaryShop->shop_logo);
        }

        return view('welcome', [
            'pageMode' => 'shop',
            'authUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'shopName' => $primaryShop?->shop_name ?? $user->name,
                'shopLogo' => $shopLogoUrl,
                'ownerName' => $primaryShop?->owner_name ?? $user->name,
                'contactNo' => $primaryShop?->contact_no ?? $user->phone,
                'location' => $primaryShop?->location,
            ],
        ]);
    }

    private function failedLoginResponse(Request $request, string $message, int $status): JsonResponse | RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return back()
            ->withErrors(['email' => $message])
            ->onlyInput('email');
    }
}
