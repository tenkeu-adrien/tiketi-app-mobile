<?php

namespace App\Http\Controllers\Api;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController  extends \Illuminate\Routing\Controller
{
        public function index()
    {
        // Admin only, add middleware if needed
        return Post::all();
    }

    public function show($id)
    {
        return Post::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $Post = Post::findOrFail($id);
        // $this->authorize('update', $Post); // Use policies for auth

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string|max:20',
            // 'age' => 'sometimes|integer|min:18',
            'availability_status' => 'sometimes|in:disponible,indisponible',
            'profile_visibility' => 'sometimes|in:public,matches_only,private',
            'itinerary_visibility' => 'sometimes|in:public,matches_only,private',
        ]);

        $Post->update($request->all());

        return $Post;
    }

    public function destroy($id)
    {
        $Post = Post::findOrFail($id);
        // $this->authorize('delete', $Post);
        $Post->delete();

        return response()->json(['message' => 'Post deleted']);
    }
}
