<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    public function index()
    {
        // Читаем файлы с диска "public" (storage/app/public/gallery)
        $publicDisk = Storage::disk('public');
        $files = $publicDisk->files('gallery');

        $images = array_map(function ($relativePath) {
            // relativePath: gallery/filename.jpg
            return [
                'path' => $relativePath,
                'url'  => Storage::url($relativePath), // /storage/gallery/filename.jpg
                'name' => basename($relativePath),
            ];
        }, $files);

        return view('gallery', ['images' => $images]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            'file'  => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
        ]);

        $file = $request->file('image') ?? $request->file('file');
        if (!$file) {
            return back()->withErrors(['image' => 'File not selected'])->withInput();
        }

        $safeName = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
        // Сохраняем прямо на диск "public" в папку gallery
        $file->storeAs('gallery', $safeName, 'public');

        return redirect()->route('gallery')->with('status', 'File uploaded: ' . $safeName);
    }
}
