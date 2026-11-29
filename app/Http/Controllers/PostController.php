<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    // GET /api/posts - semua artikel
    public function index()
    {
        return response()->json(Post::latest()->get());
    }

    // POST /api/posts - tambah artikel
    public function store(StorePostRequest $request)
    {
        // user_id otomatis diisi dengan ID pengguna yang login
        $post = $request->user()->posts()->create($request->validated());

        return response()->json($post, 201);
    }

    // GET /api/posts/{id} - satu artikel
    public function show($id)
    {
        return response()->json($this->findPost($id));
    }

    // PATCH /api/posts/{id} - ubah artikel
    public function update(UpdatePostRequest $request, $id)
    {
        $post = $this->findOwnedPost($request, $id);
        $post->update($request->validated());

        return response()->json($post);
    }

    // DELETE /api/posts/{id} - hapus artikel
    public function destroy(Request $request, $id)
    {
        $this->findOwnedPost($request, $id)->delete();

        return response()->json(['message' => 'Post berhasil dihapus']);
    }

    // Hanya pemilik artikel yang boleh lanjut
    private function findOwnedPost(Request $request, $id)
    {
        $post = $this->findPost($id);

        if ($post->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah post ini');
        }

        return $post;
    }

    // Mencari artikel, jika tidak ada kirim 404
    private function findPost($id)
    {
        $post = Post::find($id);

        if (! $post) {
            abort(404, 'Post tidak ditemukan');
        }

        return $post;
    }
    // GET /api/posts/{id}/file - buka atau unduh file lampiran
public function file($id)
{
    $post = $this->findPost($id);

    if (! $post->file_path || ! Storage::disk('public')->exists($post->file_path)) {
        abort(404, 'File tidak ditemukan');
    }

    return Storage::disk('public')->response($post->file_path, $post->file_name);
}
}