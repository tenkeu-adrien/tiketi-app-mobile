<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController  extends \Illuminate\Routing\Controller
{
    /**
     * Inscription d'un nouvel utilisateur
     */
  public function register(Request $request)
    {
        // ⭐ CORRECTION 1: Validation correcte
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            // ⭐ CORRECTION 2: Utiliser $validated au lieu de $request->name, etc.
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                // Les autres champs restent null par défaut
            ]);

            // Création du token d'authentification
            $token = $user->createToken('auth_token')->plainTextToken;

            // Retourner la réponse
            return response()->json([
                'message' => 'Inscription réussie',
                'user' => $this->formatUserResponse($user),
                'access_token' => $token,
                'token_type' => 'Bearer'
            ], 201);

        } catch (\Exception $e) {
            // Log l'erreur pour le débogage
            // \Log::error('Registration error: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Erreur lors de l\'inscription',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Connexion de l'utilisateur
     */
    public function login(Request $request)
    {
        try {
            // Validation des données
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            // Recherche de l'utilisateur
            $user = User::where('email', $request->email)->first();

            // Vérification des identifiants
            if (!$user || !Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Les identifiants sont incorrects.'],
                ]);
            }

            // Supprimer les anciens tokens si nécessaire
            // $user->tokens()->delete();

            // Création du nouveau token
            $token = $user->createToken('auth_token')->plainTextToken;

            // Retourner la réponse
            return response()->json([
                'message' => 'Connexion réussie',
                'user' => $this->formatUserResponse($user),
                'access_token' => $token,
                'token_type' => 'Bearer'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la connexion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Déconnexion de l'utilisateur
     */
    public function logout(Request $request)
    {
        try {
            // Supprimer le token courant
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'message' => 'Déconnexion réussie'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la déconnexion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupérer l'utilisateur connecté
     */
    public function user(Request $request)
    {
        try {
            $user = $request->user();
            
            return response()->json(
                $this->formatUserResponse($user)
            , 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la récupération du profil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mettre à jour le profil utilisateur
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            // Validation des données
            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|string|email|max:255|unique:users,email,' . $user->id,
                'phone' => 'nullable|string|max:20',
                'interests' => 'nullable|array',
                'interests.*' => 'string',
                'profile_visibility' => 'sometimes|in:public,matches_only,private',
                'itinerary_visibility' => 'sometimes|in:public,matches_only,private',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors()
                ], 422);
            }

            // Mise à jour des données
            $updateData = [];

            if ($request->has('name')) {
                $updateData['name'] = $request->name;
            }

            if ($request->has('email')) {
                $updateData['email'] = $request->email;
            }

            if ($request->has('phone')) {
                $updateData['phone'] = $request->phone;
            }

            if ($request->has('interests')) {
                $updateData['interests'] = $request->interests;
            }

            if ($request->has('profile_visibility')) {
                $updateData['profile_visibility'] = $request->profile_visibility;
            }

            if ($request->has('itinerary_visibility')) {
                $updateData['itinerary_visibility'] = $request->itinerary_visibility;
            }

            // Appliquer les modifications
            $user->update($updateData);

            return response()->json([
                'message' => 'Profil mis à jour avec succès',
                'user' => $this->formatUserResponse($user)
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la mise à jour du profil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Changer le mot de passe
     */
    public function changePassword(Request $request)
    {
        try {
            $user = $request->user();

            // Validation des données
            $request->validate([
                'current_password' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);

            // Vérifier l'ancien mot de passe
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'errors' => [
                        'current_password' => ['Le mot de passe actuel est incorrect.']
                    ]
                ], 422);
            }

            // Mettre à jour le mot de passe
            $user->update([
                'password' => Hash::make($request->password)
            ]);

            return response()->json([
                'message' => 'Mot de passe modifié avec succès'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors du changement de mot de passe',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Formater la réponse utilisateur
     */
    private function formatUserResponse($user)
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar, // Tu peux ajouter ce champ si tu veux
            'interests' => $user->interests ?? [],
            'profile_visibility' => $user->profile_visibility,
            'itinerary_visibility' => $user->itinerary_visibility,
            'availability_status' => $user->availability_status,
            'role' => $user->role,
            'email_verified_at' => $user->email_verified_at,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }

    /**
     * Réinitialiser le mot de passe (optionnel)
     */
    public function forgotPassword(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email'
            ]);

            // Logique d'envoi d'email de réinitialisation
            // À implémenter avec Laravel Password Reset

            return response()->json([
                'message' => 'Un email de réinitialisation a été envoyé.'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la demande de réinitialisation',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}