<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PostsController extends Controller
{
    // GET /public/posts (Read All tanpa login)
    public function index(Request $request)
    {
        $posts = Post::orderBy('id', 'DESC')->paginate(2)->toArray();

        $response = [
            'total_count' => $posts['total'],
            'limit'       => $posts['per_page'],
            'pagination'  => [
                'next_page'    => $posts['next_page_url'],
                'current_page' => $posts['current_page'],
            ],
            'data' => $posts['data'],
        ];

        return response()->json($response, 200);
    }

    // GET /public/post/{id} (Read Detail tanpa login)
    public function show($id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        return response()->json($post, 200);
    }

    // POST /public/posts (Create via endpoint publik sesuai tabel modul)
    public function create(Request $request)
    {
        $input = $request->all();
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'user_id' => 'required|exists:users,id',
        ];

        $validator = Validator::make($input, $validationRules);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $post = Post::create($input);
        return response()->json($post, 201);
    }
}