<?php

namespace App\Models;

use App\Services\UploadService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class LoginSlideModel extends Model
{
    use HasUuids;

    protected $table = 'login_slides';

    protected $fillable = ['title', 'subtitle', 'image_path', 'sort_order', 'is_active', 'is_builtin'];

    protected $casts = ['is_active' => 'boolean', 'is_builtin' => 'boolean', 'sort_order' => 'integer'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        $p = (string) $this->image_path;

        return str_starts_with($p, '/') ? asset(ltrim($p, '/')) : UploadService::url($p);
    }

    /** Slides actives, dans l'ordre, pour la page de connexion (mises en cache). */
    public static function activeForLogin(): array
    {
        return Cache::remember('login.slides', 600, fn () => static::where('is_active', true)
            ->orderBy('sort_order')->get(['id', 'title', 'subtitle', 'image_path'])
            ->map(fn ($s) => ['id' => $s->id, 'title' => $s->title, 'subtitle' => $s->subtitle, 'url' => $s->url])
            ->all());
    }

    public static function flush(): void
    {
        Cache::forget('login.slides');
    }
}
