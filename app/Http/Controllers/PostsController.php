<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\UploadedImage;
use Illuminate\Http\Request;
use SimpleXMLElement;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PostsController extends Controller
{
    private function validateAccept(Request $request)
    {
        $accept = $request->header('Accept');

        if ($accept === '*/*' || empty($accept)) {
            return 'application/json';
        }

        if ($accept !== 'application/json' && $accept !== 'application/xml') {
            return false;
        }
        return $accept;
    }

    private function buildResponse($data, $acceptHeader, $status = 200)
    {
        if ($acceptHeader === 'application/xml') {
            $xml = new SimpleXMLElement('<root/>');
            $arrayData = json_decode(json_encode($data), true);
            $this->arrayToXml($arrayData, $xml);
            return response($xml->asXML(), $status)->header('Content-Type', 'application/xml');
        }

        return response()->json($data, $status);
    }

    private function arrayToXml($data, &$xmlData)
    {
        foreach ($data as $key => $value) {
            if (is_numeric($key)) {
                $key = 'item';
            }
            if (is_array($value)) {
                $subnode = $xmlData->addChild($key);
                $this->arrayToXml($value, $subnode);
            } else {
                $xmlData->addChild((string)$key, htmlspecialchars((string)$value));
            }
        }
    }

    // Helper response 403 Forbidden
    private function unauthorizedResponse()
    {
        return response()->json([
            'success' => false,
            'status'  => 403,
            'message' => 'You are unauthorized'
        ], 403);
    }

    // GET /posts (Read All)
    public function index(Request $request)
    {
        if (Gate::denies('read-post')) {
            return $this->unauthorizedResponse();
        }

        if (Auth::user()->role === 'admin') {
            $posts = Post::orderBy('id', 'DESC')->paginate(2)->toArray();
        } else {
            $posts = Post::where(['user_id' => Auth::user()->id])
                ->orderBy('id', 'DESC')
                ->paginate(2)
                ->toArray();
        }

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

    // POST /posts (Create) -> Tantangan #1
    public function store(Request $request)
    {
        if (Gate::denies('create-post')) {
            return $this->unauthorizedResponse();
        }

        $input = $request->only(['title', 'content', 'status', 'image']);
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'image'   => UploadedImage::RULE,
        ];

        $validator = Validator::make($input, $validationRules);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        unset($input['image']);

        // user_id otomatis diambil dari user yang sedang login
        $input['user_id'] = Auth::user()->id;

        $post = new Post($input);
        UploadedImage::save($post, 'image_post', $request->file('image'));
        return response()->json($post, 201);
    }

    // GET /post/{id} (Read Detail) -> Tantangan #2
    public function show(Request $request, $id)
    {
        $accept = $this->validateAccept($request);
        if (!$accept) {
            return response('Not Acceptable!', 406);
        }

        $post = Post::find($id);
        if (!$post) {
            abort(404);
        }

        if (Gate::denies('read-detail-post', $post)) {
            return $this->unauthorizedResponse();
        }

        return $this->buildResponse($post, $accept, 200);
    }

    // PUT /post/{id} (Update)
    public function update(Request $request, $id)
    {
        $post = Post::find($id);
        if (!$post) {
            abort(404);
        }

        if (Gate::denies('update-post', $post)) {
            return $this->unauthorizedResponse();
        }

        $input = $request->only(['title', 'content', 'status']);
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
        ];

        $validator = Validator::make($input, $validationRules);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $post->fill($input);
        $post->save();

        return response()->json($post, 200);
    }

    // DELETE /post/{id} (Delete) -> Tantangan #3
    public function destroy(Request $request, $id)
    {
        $accept = $this->validateAccept($request);
        if (!$accept) {
            return response('Not Acceptable!', 406);
        }

        $post = Post::find($id);
        if (!$post) {
            abort(404);
        }

        if (Gate::denies('delete-post', $post)) {
            return $this->unauthorizedResponse();
        }

        $post->delete();
        UploadedImage::delete('image_post', $post->image);
        return $this->buildResponse(['message' => 'Post deleted successfully'], $accept, 200);
    }

    public function image($imageName)
    {
        return UploadedImage::response('image_post', $imageName);
    }
}
