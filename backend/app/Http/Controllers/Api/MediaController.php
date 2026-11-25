<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StoreMediaRequest;
use App\Services\ImageProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function __construct(private ImageProcessor $imageProcessor) {}

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $file = $request->file('image');
        $disk = $this->resolveDisk();
        $extension = strtolower($file->extension());
        $path = $file->storeAs('posts', Str::uuid().'.'.$extension, $disk);

        $this->imageProcessor->process($disk, $path, $extension);

        return response()->json([
            'path' => $path,
            'url' => Storage::disk($disk)->url($path),
        ], 201);
    }

    /**
     * Cloudflare R2 once credentials exist, otherwise the local public disk
     * (see backend/.env.example) — keeps uploads working either way.
     */
    private function resolveDisk(): string
    {
        return filled(config('filesystems.disks.r2.key')) ? 'r2' : 'public';
    }
}
