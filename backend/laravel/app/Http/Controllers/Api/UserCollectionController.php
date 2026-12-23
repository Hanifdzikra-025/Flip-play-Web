<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddMediaToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Response;

class UserCollectionController extends Controller
{
    public function index(User $user)
    {
        return MediaResource::collection(
            $user->media()->orderBy('title')->get()
        );
    }

    public function store(AddMediaToCollectionRequest $request, User $user)
    {
        $user->media()->attach($request->validated('media_id'));
        $media = Media::with('users')->findOrFail($request->validated('media_id'));

        return (new MediaResource($media))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(User $user, Media $media): Response
    {
        if (! $user->media()->whereKey($media->id)->exists()) {
            abort(Response::HTTP_NOT_FOUND, 'Media tidak ditemukan di koleksi pengguna.');
        }

        $user->media()->detach($media->id);

        return response()->noContent();
    }
}
