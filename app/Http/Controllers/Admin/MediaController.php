<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(protected MediaService $mediaService) {}

    public function index(Request $request): View
    {
        $media = Media::when($request->folder, fn($q) => $q->where('folder', $request->folder))
            ->latest()
            ->paginate(30);

        return view('admin.cms.media.index', compact('media'));
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'files.*' => 'required|file|max:5120',
            'folder'  => 'nullable|string|max:255',
        ]);

        foreach ($request->file('files') as $file) {
            $this->mediaService->upload($file, $request->folder);
        }

        return back()->with('success', 'تم رفع الملفات بنجاح');
    }

    public function destroy(Media $media): RedirectResponse
    {
        $this->mediaService->delete($media);
        return back()->with('success', 'تم حذف الملف');
    }
}