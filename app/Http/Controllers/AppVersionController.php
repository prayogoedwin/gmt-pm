<?php

namespace App\Http\Controllers;

use App\Models\AppVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppVersionController extends Controller
{
    public function latest(): RedirectResponse
    {
        return redirect()->route('filament.admin.pages.download-app');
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

    public function publicDownload(AppVersion $appVersion): StreamedResponse
    {
        abort_unless($appVersion->is_published, 404);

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
