<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::with('author')
            ->when(!$request->all_posts, fn($q) => $q->where('published', true))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->search, fn($q) => $q
                ->where('title_ar', 'like', "%{$request->search}%")
                ->orWhere('title_en', 'like', "%{$request->search}%"));

        return response()->json($query->latest('published_date')->paginate($request->per_page ?? 9));
    }

    public function show(BlogPost $blogPost)
    {
        $blogPost->increment('views');
        return response()->json($blogPost->load('author'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title_ar'   => 'required|string|max:255',
            'title_en'   => 'required|string|max:255',
            'excerpt_ar' => 'nullable|string',
            'excerpt_en' => 'nullable|string',
            'content_ar' => 'nullable|string',
            'content_en' => 'nullable|string',
            'category'   => 'required|in:local,international,tips,news,business',
            'read_time'  => 'nullable|integer|min:1',
            'published'  => 'boolean',
        ]);

        $data['slug']           = Str::slug($data['title_en']) . '-' . time();
        $data['author_id']      = $request->user()->id;
        $data['published_date'] = now();

        return response()->json(BlogPost::create($data), 201);
    }

    public function update(Request $request, BlogPost $blogPost)
    {
        $data = $request->validate([
            'title_ar'   => 'sometimes|string|max:255',
            'title_en'   => 'sometimes|string|max:255',
            'excerpt_ar' => 'nullable|string',
            'excerpt_en' => 'nullable|string',
            'content_ar' => 'nullable|string',
            'content_en' => 'nullable|string',
            'category'   => 'sometimes|in:local,international,tips,news,business',
            'read_time'  => 'nullable|integer|min:1',
            'published'  => 'sometimes|boolean',
        ]);

        if (isset($data['title_en'])) {
            $data['slug'] = Str::slug($data['title_en']) . '-' . $blogPost->id;
        }

        $blogPost->update($data);
        return response()->json($blogPost->fresh('author'));
    }

    public function destroy(BlogPost $blogPost)
    {
        $blogPost->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }
}
