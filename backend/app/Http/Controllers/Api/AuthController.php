<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'birthdate' => $request->validated('birthdate'),
        ]);

        $token = $user->createToken(
            $request->userAgent() ?? 'unknown-device',
            ['*'],
            now()->addMinutes(config('broapp.token_expiration_minutes'))
        );

        $user->sendEmailVerificationNotification();

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales no son correctas.'],
            ]);
        }

        $token = $user->createToken(
            $request->validated('device_name'),
            ['*'],
            now()->addMinutes(config('broapp.token_expiration_minutes'))
        );

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function updateMe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[+0-9 ]{6,30}$/'],
            'avatar_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ]);

        $user = $request->user();

        // Changing email means re-proving ownership of the new address — otherwise someone could
        // verify with an address they really own, then switch to an arbitrary unverified one while
        // the account keeps showing as "verified". email_verified_at isn't mass-assignable, so this
        // has to happen as its own explicit step, not folded into the update() below.
        $emailChanged = isset($data['email']) && $data['email'] !== $user->email;

        $user->update($data);

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();
        }

        return response()->json($user->fresh());
    }

    /**
     * The link the verification email points to — a signed URL (no bearer token needed), since
     * it's opened straight from the user's mail client, not from inside the logged-in app. Redirects
     * to the frontend either way so the person always lands somewhere coherent, not raw JSON.
     */
    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $frontendUrl = rtrim(config('broapp.frontend_url'), '/');
        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect("{$frontendUrl}/auth/email-verified?status=invalid");
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect("{$frontendUrl}/auth/email-verified?status=ok");
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Tu email ya estaba verificado.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Te hemos enviado un nuevo enlace de verificación.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        // Always the same response regardless of whether the email exists or the reset-link send
        // succeeded — returning a different status for "known" vs "unknown" emails lets anyone
        // enumerate every registered address by probing this endpoint.
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'Si existe una cuenta con ese email, te hemos enviado un enlace para restablecer la contraseña.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                ])->save();

                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        return response()->json([
            'message' => __($status),
        ], $status === Password::PASSWORD_RESET ? 200 : 422);
    }
}
