<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AppVersion extends Model
{
    protected $fillable = [
        'version',
        'version_code',
        'changelog',
        'file_path',
        'file_name',
        'file_size',
        'is_published',
        'published_at',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'version_code' => 'integer',
            'file_size' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (AppVersion $version): void {
            if (! $version->isDirty('file_path')) {
                return;
            }

            $previous = $version->getOriginal('file_path');

            if (is_string($previous) && $previous !== $version->file_path) {
                $version->deleteStoredFile($previous);
            }
        });

        static::deleted(function (AppVersion $version): void {
            $version->deleteStoredFile($version->file_path);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setFilePathAttribute(mixed $value): void
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        $this->attributes['file_path'] = $value;
    }

    public function downloadFilename(): string
    {
        return 'GMT-PM-'.$this->version.'.apk';
    }

    public function storedApkPath(): ?string
    {
        return $this->safeApkPath($this->file_path);
    }

    public function syncFileSize(): void
    {
        $path = $this->storedApkPath();

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return;
        }

        $this->forceFill([
            'file_size' => Storage::disk('local')->size($path),
        ])->saveQuietly();
    }

    public function deleteStoredFile(?string $path): void
    {
        $safePath = $this->safeApkPath($path);

        if ($safePath === null) {
            return;
        }

        Storage::disk('local')->delete($safePath);
    }

    private function safeApkPath(mixed $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (! str_starts_with($path, 'app-versions/') || str_contains($path, '..')) {
            return null;
        }

        if (! str_ends_with(strtolower($path), '.apk')) {
            return null;
        }

        return $path;
    }
}
