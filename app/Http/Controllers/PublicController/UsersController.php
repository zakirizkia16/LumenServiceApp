<?php


namespace App\Http\Controllers\PublicController;

use App\Http\Controllers\Controller;
use App\Models\User;

class UsersController extends Controller
{
    // GET /public/users/{id} (User + Profile + Posts + Comments)
    public function show($id)
    {
        $user = User::with(['profile', 'posts', 'comments'])->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        return response()->json($user, 200);
    }
}