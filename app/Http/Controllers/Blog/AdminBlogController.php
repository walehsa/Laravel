<?php

namespace App\Http\Controllers\Blog;

use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Admin\Http\Controllers\Controller;

class AdminBlogController extends Controller
{
    /**
     * List all posts.
     */
    public function index(): View
    {
        return view('admin-extras.blog.index', [
            'posts' => BlogPost::query()->latest('published_at')->latest('id')->get(),
        ]);
    }

    /**
     * Show the empty form.
     */
    public function create(): View
    {
        return view('admin-extras.blog.form', ['post' => new BlogPost(['status' => true])]);
    }

    /**
     * Save a new post.
     */
    public function store(): RedirectResponse
    {
        $post = new BlogPost;

        $this->fill($post);

        session()->flash('success', 'Статтю створено.');

        return redirect()->route('admin.blog.edit', $post->id);
    }

    /**
     * Show the edit form.
     */
    public function edit(int $id): View
    {
        return view('admin-extras.blog.form', ['post' => BlogPost::findOrFail($id)]);
    }

    /**
     * Save changes to a post.
     */
    public function update(int $id): RedirectResponse
    {
        $this->fill(BlogPost::findOrFail($id));

        session()->flash('success', 'Зміни збережено.');

        return redirect()->route('admin.blog.edit', $id);
    }

    /**
     * Delete a post together with its pictures.
     */
    public function destroy(int $id): RedirectResponse
    {
        $post = BlogPost::findOrFail($id);

        foreach (array_filter([$post->cover, ...($post->gallery ?? [])]) as $path) {
            Storage::disk('public')->delete($path);
        }

        $post->delete();

        $this->clearCache();

        session()->flash('success', 'Статтю видалено.');

        return redirect()->route('admin.blog.index');
    }

    /**
     * Validate the form and store the post with its pictures.
     */
    protected function fill(BlogPost $post): void
    {
        $data = request()->validate([
            'title_uk' => 'required|max:255',
            'title_ru' => 'nullable|max:255',
            'slug' => 'nullable|max:200|regex:/^[a-z0-9-]+$/',
            'excerpt_uk' => 'nullable|max:1000',
            'excerpt_ru' => 'nullable|max:1000',
            'content_uk' => 'nullable',
            'content_ru' => 'nullable',
            'meta_title_uk' => 'nullable|max:255',
            'meta_title_ru' => 'nullable|max:255',
            'meta_description_uk' => 'nullable|max:500',
            'meta_description_ru' => 'nullable|max:500',
            'published_at' => 'nullable|date',
            'cover_file' => 'nullable|image|max:10240',
            'gallery_files.*' => 'nullable|image|max:10240',
        ]);

        foreach (['content_uk', 'content_ru'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? clean_content($data[$field]) : null;
        }

        $data['status'] = request()->boolean('status');
        $data['published_at'] = $data['published_at'] ?? now();
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? '', $data['title_uk'], $post);

        unset($data['cover_file'], $data['gallery_files']);

        $post->fill($data);

        $this->applyImages($post);

        $post->save();

        $this->clearCache();
    }

    /**
     * Store the cover and gallery, remove ticked pictures and keep the order.
     */
    protected function applyImages(BlogPost $post): void
    {
        if (request()->boolean('remove_cover') && $post->cover) {
            Storage::disk('public')->delete($post->cover);

            $post->cover = null;
        }

        if ($file = request()->file('cover_file')) {
            if ($post->cover) {
                Storage::disk('public')->delete($post->cover);
            }

            $post->cover = $this->storeImage($file);
        }

        $gallery = $post->gallery ?? [];

        foreach ((array) request()->input('remove_gallery', []) as $path) {
            if (in_array($path, $gallery, true)) {
                Storage::disk('public')->delete($path);

                $gallery = array_values(array_diff($gallery, [$path]));
            }
        }

        foreach ((array) request()->file('gallery_files', []) as $file) {
            $gallery[] = $this->storeImage($file);
        }

        $post->gallery = $gallery;
    }

    /**
     * Shrink a picture to at most 1600 px wide, save it as WebP and return its storage path.
     */
    protected function storeImage(UploadedFile $file): string
    {
        $path = 'blog/'.date('Y/m').'/'.Str::random(20).'.webp';

        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            return $file->store('blog', 'public');
        }

        if (imagesx($image) > 1600) {
            $image = imagescale($image, 1600, -1, IMG_BICUBIC);
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 82);
        $binary = ob_get_clean();

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * Build a unique Latin address for the post.
     */
    protected function uniqueSlug(string $slug, string $title, BlogPost $post): string
    {
        $base = Str::slug($slug ?: $title, '-', 'uk') ?: 'stattya';

        $candidate = $base;

        $i = 2;

        while (BlogPost::where('slug', $candidate)->when($post->exists, fn ($q) => $q->where('id', '!=', $post->id))->exists()) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }

    /**
     * Forget cached storefront pages so the change is visible at once.
     */
    protected function clearCache(): void
    {
        ResponseCache::clear();
    }
}
