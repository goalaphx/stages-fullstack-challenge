<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticleController extends Controller
{
    /**
     * Display a listing of articles.
     */
    public function index(Request $request)
    {
        // if performance_test is set, bypass cache to measure real behavior
        $bypassCache = $request->has('performance_test');

        // build a cache key based on full request params (page, search, etc.)
        $cacheKey = 'articles.index:' . md5($request->fullUrl());

        if (!$bypassCache) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return response()->json($cached);
            }
        }

        $query = Article::with('author')->withCount('comments')->orderBy('created_at', 'desc');
        $articles = $query->get();

        $result = $articles->map(function ($article) use ($request) {
            if ($request->has('performance_test')) {
                usleep(30000);
            }

            // build image variants if image_path present
            $image = null;
            if (!empty($article->image_path)) {
                $base = $article->image_path; // expected like 'images/xxxxx_large.jpg' or 'images/xxxxx_original.jpg'
                $info = pathinfo($base);
                $name = preg_replace('/_(original|large|medium|thumb)$/', '', $info['filename']);
                $ext = $info['extension'] ?? 'jpg';
                $image = [
                    'large' => "/storage/images/{$name}_large.{$ext}",
                    'medium' => "/storage/images/{$name}_medium.{$ext}",
                    'thumb' => "/storage/images/{$name}_thumb.{$ext}",
                    'large_webp' => "/storage/images/{$name}_large.webp",
                    'medium_webp' => "/storage/images/{$name}_medium.webp",
                    'thumb_webp' => "/storage/images/{$name}_thumb.webp",
                ];
            }

            return [
                'id' => $article->id,
                'title' => $article->title,
                'content' => substr($article->content, 0, 200) . '...',
                'author' => $article->author->name ?? null,
                'comments_count' => $article->comments_count,
                'published_at' => $article->published_at,
                'created_at' => $article->created_at,
                'image' => $image,
            ];
        })->all();

        // store cache for 60s and record the key for later invalidation
        if (!$bypassCache) {
            Cache::put($cacheKey, $result, 60);
            $keys = Cache::get('articles.index.keys', []);
            if (!in_array($cacheKey, $keys, true)) {
                $keys[] = $cacheKey;
                Cache::put('articles.index.keys', $keys, 3600);
            }
        }

        return response()->json($result);
    }

    /**
     * Display the specified article.
     */
    public function show($id)
    {
        $article = Article::with(['author', 'comments.user'])->findOrFail($id);

        return response()->json([
            'id' => $article->id,
            'title' => $article->title,
            'content' => $article->content,
            'author' => $article->author->name,
            'author_id' => $article->author->id,
            'image_path' => $article->image_path,
            'published_at' => $article->published_at,
            'created_at' => $article->created_at,
            'comments' => $article->comments->map(function ($comment) {
                return [
                    'id' => $comment->id,
                    'content' => $comment->content,
                    'user' => $comment->user->name,
                    'created_at' => $comment->created_at,
                ];
            }),
        ]);
    }

    /**
     * Search articles.
     */

    // BUG 1 : SQL Injection vulnerability fixed by using Eloquent query builder with bindings
   
// SEC-002

    // Use Eloquent bindings to prevent SQL injection
    public function search(Request $request)
    {
        $query = trim((string) $request->input('q', ''));
        if ($query === '') {
            return response()->json([]);
        }

        if (mb_strlen($query) > 200) {
            $query = mb_substr($query, 0, 200);
        }

        $articles = Article::with('author')
            ->where('title', 'LIKE', "%{$query}%")
            ->orWhere('content', 'LIKE', "%{$query}%")
            ->orderBy('published_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json($articles);
    }


    /**
     * Store a newly created article.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|max:255',
            'content' => 'required',
            'author_id' => 'required|exists:users,id',
            'image_path' => 'nullable|string',
        ]);

        $article = Article::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'author_id' => $validated['author_id'],
            'image_path' => $validated['image_path'] ?? null,
            'published_at' => now(),
        ]);

        $this->invalidateArticleCaches();

        return response()->json($article, 201);
    }

    /**
     * Update the specified article.
     */
    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|max:255',
            'content' => 'sometimes|required',
        ]);

        

        $article->update($validated);

        $this->invalidateArticleCaches();

        

        return response()->json($article);
    }

    /**
     * Remove the specified article.
     */
    public function destroy($id)
    {
        $article = Article::findOrFail($id);
        $article->delete();

        $this->invalidateArticleCaches();

        return response()->json(['message' => 'Article deleted successfully']);
    }

    protected function invalidateArticleCaches()
    {
        // remove tracked article list keys
        $keys = Cache::pull('articles.index.keys', []);
        foreach ($keys as $k) {
            Cache::forget($k);
        }

        // also clear stats cache
        Cache::forget('stats.index');
    }
}

