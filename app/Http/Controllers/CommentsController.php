<?php


namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CommentsController extends Controller
{
    // POST /post/{postId}/comments (Create Comment - butuh Login)
    public function store(Request $request, $postId)
    {
        $post = Post::find($postId);
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'comment' => 'required|min:3',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => Auth::user()->id,
            'comment' => $request->input('comment'),
        ]);

        // Sertakan objek user pada response
        $comment->load(['user' => function ($query) {
            $query->select('id', 'name', 'email');
        }]);

        return response()->json($comment, 201);
    }

    // GET /public/post/{postId}/comments (List Comment per Post + objek user)
    public function getByPost($postId)
    {
        $post = Post::find($postId);
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $comments = Comment::with(['user' => function ($query) {
            $query->select('id', 'name', 'email');
        }])
            ->where('post_id', $postId)
            ->orderBy('id', 'DESC')
            ->get();

        return response()->json([
            'post_id'     => (int) $postId,
            'total_count' => $comments->count(),
            'data'        => $comments,
        ], 200);
    }
}