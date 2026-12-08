<?php


namespace App\Http\Controllers;

use App\Models\Profile;
use App\Support\UploadedImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ProfilesController extends Controller
{
    // POST /profiles (Create / Update Profile user yang login - One-to-One)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|min:2|max:100',
            'last_name'  => 'required|string|min:2|max:100',
            'summary'    => 'nullable|string',
            'image'      => UploadedImage::RULE,
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $profile = Profile::firstOrNew(['user_id' => Auth::user()->id]);
        $profile->fill($request->only(['first_name', 'last_name']));
        $profile->summary = $request->input('summary');
        UploadedImage::save($profile, 'image_profile', $request->file('image'));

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

    public function image($imageName)
    {
        return UploadedImage::response('image_profile', $imageName);
    }
}
