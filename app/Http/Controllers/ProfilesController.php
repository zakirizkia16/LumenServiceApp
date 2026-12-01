<?php


namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ProfilesController extends Controller
{
    // POST /profiles (Create / Update Profile user yang login - One-to-One)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|min:2',
            'last_name'  => 'required|min:2',
            'summary'    => 'nullable|string',
            'image'      => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $profile = Profile::updateOrCreate(
            ['user_id' => Auth::user()->id],
            [
                'first_name' => $request->input('first_name'),
                'last_name'  => $request->input('last_name'),
                'summary'    => $request->input('summary'),
                'image'      => $request->input('image'),
            ]
        );

        $profile->load(['user' => function ($query) {
            $query->select('id', 'name', 'email', 'role');
        }]);

        return response()->json($profile, 200);
    }

    // GET /public/profiles/{userId} (Read Detail Profile + objek user)
    public function show($userId)
    {
        $profile = Profile::with(['user' => function ($query) {
            $query->select('id', 'name', 'email', 'role');
        }])->where('user_id', $userId)->first();

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profile not found'
            ], 404);
        }

        return response()->json($profile, 200);
    }
}