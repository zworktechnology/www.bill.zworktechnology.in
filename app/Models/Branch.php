<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    use HasFactory;

    protected $fillable = ['name', 'code', 'email', 'phone', 'address', 'city', 'state', 'pincode', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $query : $query->where(function (Builder $q) use ($term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $q->where('name', 'like', $like)->orWhere('code', 'like', $like)->orWhere('city', 'like', $like);
        });
    }

    public function location(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ') ?: '—';
    }
}
