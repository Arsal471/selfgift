<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signed-in person's own photo. Photos are private, so they have no public address.
 */
class AvatarController extends Controller
{
    public function __invoke(#[CurrentUser] User $user): StreamedResponse
    {
        abort_unless($user->avatar_photo && Storage::exists($user->avatar_photo), 404);

        return Storage::response($user->avatar_photo, headers: ['Cache-Control' => 'private, max-age=604800']);
    }
}
