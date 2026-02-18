<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\User;

class ProfileController   extends \Illuminate\Routing\Controller
{
    public function updateVisibility(Request $request)
    {
        $request->validate([
            'profile_visibility' => 'required|in:public,matches_only,private',
            'itinerary_visibility' => 'required|in:public,matches_only,private',
        ]);

        $user = $request->user();
        $user->update($request->all());

        return $user;
    }

    public function getMatches($id)
    {
        $user = User::findOrFail($id);
        return $user->matches()->get(); // Adjust based on relations
    }
}