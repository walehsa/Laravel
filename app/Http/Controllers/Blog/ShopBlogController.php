<?php

namespace App\Http\Controllers\Blog;

use App\Models\BlogPost;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ShopBlogController extends Controller
{
    /**
     * Blog listing.
     */
    public function index(): View
    {
        return view('shop-extras.blog.index', [
            'posts' => BlogPost::published()->latest('published_at')->latest('id')->paginate(12),
        ]);
    }

    /**
     * Small HTML fragment with the latest posts for the home page.
     */
    public function latest(): View
    {
        return view('shop-extras.blog.latest', [
            'posts' => BlogPost::published()->latest('published_at')->latest('id')->limit(3)->get(),
        ]);
    }

    /**
     * Single post.
     */
    public function show(string $slug): View
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();

        $others = BlogPost::published()->where('id', '!=', $post->id)->latest('published_at')->limit(3)->get();

        return view('shop-extras.blog.show', compact('post', 'others'));
    }
}
