<?php

namespace App\Http\Controllers;

use App\Models\AppVersion;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppVersionController extends Controller
{
    public function latest(): StreamedResponse
    {
        $version = AppVersion::query()
            ->where('is_published', true)
            ->orderByDesc('version_code')
            ->orderByDesc('id')
            ->firstOrFail();

        return $this->send($version);
    }

    public function download(AppVersion $appVersion): StreamedResponse
    {
        $user = auth()->user();

        abort_unless($user !== null, 403);

        if (! $appVersion->is_published && ! $user->hasRole('super_admin')) {
            abort(403);
        }

        return $this->send($appVersion);
    }

    private function send(AppVersion $appVersion): StreamedResponse
    {
        $path = $appVersion->storedApkPath();

        abort_unless($path !== null && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $appVersion->downloadFilename(), [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
