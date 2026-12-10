<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BlogPost extends Model
{
    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'status' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Only posts that are visible on the storefront.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Read a translated field for the current locale, falling back to Ukrainian.
     */
    public function t(string $field): ?string
    {
        $locale = app()->getLocale() === 'ru' ? 'ru' : 'uk';

        return $this->{$field.'_'.$locale} ?: $this->{$field.'_uk'};
    }

    /**
     * Public URL of an image stored for the blog.
     */
    public static function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Public URL of the cover, or of the first gallery picture when there is no cover.
     */
    public function coverUrl(): ?string
    {
        return static::imageUrl($this->cover ?: ($this->gallery[0] ?? null));
    }

    /**
     * Public address of the post page.
     */
    public function url(): string
    {
        return route('shop.blog.show', $this->slug);
    }
}
