<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Localisation;
use App\Models\UserPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Password as ForgotPassword;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'phone' => 'required|string|max:20',
            'role_id' => 'required|exists:roles,id',
            'city' => 'required|string|max:255',
            'neighborhood' => 'required|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // Créer ou trouver la localisation
        $localisation = Localisation::firstOrCreate(
            [
                'city' => $request->city,
                'neighborhood' => $request->neighborhood
            ],
            [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude
            ]
        );

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'role_id' => $request->role_id,
            'localisation_id' => $localisation->id,
            'description' => $request->description,
        ]);

        UserPreference::create([
            'user_id' => $user->id,
            'rayon_notifications' => 10,
            'categories_preferees' => ['all'],
            'types_preferes' => ['don', 'vente', 'echange'],
            'notifications_actives' => true,
            'langue' => 'fr',
            'theme' => 'clair'
        ]);

        // envoi l'email de verification
        $user->sendEmailVerificationNotification();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user->load(['role', 'localisation']),
            'access_token' => $token,
            'token_type' => 'Bearer',
            'message' => 'Inscription réussie. Un email de vérification a été envoyé.'
        ], 201);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Identifiants de connexion invalides'
            ], 401);
        }

        $user = User::with(['role', 'localisation', 'preference'])->where('email', $request->email)->firstOrFail();

        // supprime le token existant
        $user->tokens()->delete();

        // Vérification d'email
        if (!$user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Veuillez vérifier votre adresse email avant de vous connecter.',
                'user' => $user,
                'email_verified' => false
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'email_verified' => true
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }

    public function user(Request $request)
    {
        return response()->json($request->user()->load(['role', 'localisation', 'preference']));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|required|string|max:20',
            'description' => 'nullable|string|max:500',
            'city' => 'sometimes|required|string|max:255',
            'neighborhood' => 'sometimes|required|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->has('city') || $request->has('neighborhood')) {
            $localisation = Localisation::firstOrCreate(
                [
                    'city' => $request->city ?? $user->localisation->city,
                    'neighborhood' => $request->neighborhood ?? $user->localisation->neighborhood
                ],
                [
                    'latitude' => $request->latitude,
                    'longitude' => $request->longitude
                ]
            );
            $user->localisation_id = $localisation->id;
        }

       
        if ($request->hasFile('avatar')) {
            // supprimer l'ancien avatar s'il existe
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $avatarPath;
        }

        $user->update($request->only(['name', 'phone', 'description']));

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'user' => $user->load(['role', 'localisation', 'preference'])
        ]);
    }

    public function resendVerificationEmail(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email déjà vérifié.'
            ], 400);
        }

        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Email de vérification envoyé avec succès.'
        ]);
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::find($id);

        if (!$user || !hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return response()->json([
                'message' => 'Lien de vérification invalide.'
            ], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Email déjà vérifié.'
            ], 400);
        }

        $user->markEmailAsVerified();

        return response()->json([
            'message' => 'Email vérifié avec succès.'
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $status = ForgotPassword::sendResetLink(
            $request->only('email')
        );

        return $status === ForgotPassword::RESET_LINK_SENT
            ? response()->json(['message' => __($status)])
            : response()->json(['errors' => ['email' => __($status)]], 422);
    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $status = ForgotPassword::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new \Illuminate\Auth\Events\PasswordReset($user));
            }
        );

        return $status === ForgotPassword::PASSWORD_RESET
            ? response()->json(['message' => __($status)])
            : response()->json(['errors' => ['email' => __($status)]], 422);
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'errors' => ['current_password' => 'Mot de passe actuel incorrect']
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Mot de passe mis à jour avec succès'
        ]);
    }
}