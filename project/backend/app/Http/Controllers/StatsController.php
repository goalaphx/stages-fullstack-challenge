<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /**
     * Get blog statistics.
     */
    public function index()
    {
        // cache stats for 5 minutes
        return Cache::remember('stats.index', 300, function () {
            $totalArticles = Article::count();
            $totalComments = Comment::count();
            $totalUsers = User::count();

            $mostCommented = Article::select('articles.*', DB::raw('COUNT(comments.id) as comments_count'))
                ->leftJoin('comments', 'articles.id', '=', 'comments.article_id')
                ->groupBy('articles.id', 'articles.title', 'articles.content', 'articles.author_id', 
                          'articles.image_path', 'articles.published_at', 'articles.created_at', 'articles.updated_at')
                ->orderBy('comments_count', 'desc')
                ->limit(5)
                ->get();

            $recentArticles = Article::with('author')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();

            return [
                'total_articles' => $totalArticles,
                'total_comments' => $totalComments,
                'total_users' => $totalUsers,
                'most_commented' => $mostCommented,
                'recent_articles' => $recentArticles,
            ];
        });
    }
}

