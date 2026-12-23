<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $search = $validated['search'] ?? null;

        $media = Media::query()
            ->when($search !== null && trim($search) !== '', function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->orderBy('title')
            ->get();

        return MediaResource::collection($media);
    }

    public function store(StoreMediaRequest $request)
    {
        $attributes = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            $attributes['thumbnail_path'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $media = Media::create($attributes);

        return (new MediaResource($media))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $attributes = $request->safe()->except('thumbnail');
        $previousThumbnailPath = $media->thumbnail_path;

        if ($request->hasFile('thumbnail')) {
            $attributes['thumbnail_path'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $media->update($attributes);

        if (
            isset($attributes['thumbnail_path'])
            && $previousThumbnailPath !== null
            && $previousThumbnailPath !== $attributes['thumbnail_path']
        ) {
            $this->deleteThumbnail($previousThumbnailPath);
        }

        return new MediaResource($media->load('users'));
    }

    public function destroy(Media $media): Response
    {
        $thumbnailPath = $media->thumbnail_path;
        $media->delete();
        $this->deleteThumbnail($thumbnailPath);

        return response()->noContent();
    }

    private function storeThumbnail(UploadedFile $thumbnail): string
    {
        $path = $thumbnail->store('thumbnails', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the uploaded thumbnail.');
        }

        return $path;
    }

    private function deleteThumbnail(?string $path): void
    {
        if ($path !== null && ! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Unable to delete the stored thumbnail.');
        }
    }
}
