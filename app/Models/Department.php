<?php

namespace App\Models;

use App\Services\DepartmentDirectory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'head_user_id',
    ];

    public function getNameAttribute(?string $value): string
    {
        return DepartmentDirectory::displayName(
            (string) $value,
            (string) ($this->attributes['code'] ?? ''),
        );
    }

    public function getDirectoryLabelAttribute(): string
    {
        return (string) ($this->relations['directoryMetadata']['label'] ?? $this->name);
    }

    /** @return array<int, int> */
    public function getDirectoryIdsAttribute(): array
    {
        return (array) ($this->relations['directoryMetadata']['ids'] ?? [$this->id]);
    }

    /** @return array<int, string> */
    public function getDirectoryNamesAttribute(): array
    {
        return (array) ($this->relations['directoryMetadata']['names'] ?? [$this->name]);
    }

    public function getUsersCountAttribute(mixed $value): int
    {
        return (int) ($this->relations['directoryMetadata']['users_count'] ?? $value ?? 0);
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
