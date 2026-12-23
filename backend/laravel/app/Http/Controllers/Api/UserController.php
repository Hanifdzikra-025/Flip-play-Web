<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return UserResource::collection(User::query()->orderBy('name')->get());
    }

    public function show(User $user)
    {
        return new UserResource($user->load('media'));
    }
}
