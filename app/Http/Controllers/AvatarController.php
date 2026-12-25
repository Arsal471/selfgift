<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CartoonArt;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signed-in person's own pictures. They are private, so they have no public address.
 */
class AvatarController extends Controller
{
    private const array CACHE = ['Cache-Control' => 'private, max-age=604800'];

    public function __invoke(#[CurrentUser] User $user): StreamedResponse|Response
    {
        if ($user->avatar_photo && Storage::exists($user->avatar_photo)) {
            return Storage::response($user->avatar_photo, headers: self::CACHE);
        }

        return $this->svg((new CartoonArt($user->cartoon()))->face());
    }

    public function cartoon(#[CurrentUser] User $user, string $pose): Response
    {
        return $this->svg((new CartoonArt($user->cartoon()))->body($pose));
    }

    private function svg(string $picture): Response
    {
        return response($picture, headers: ['Content-Type' => 'image/svg+xml', ...self::CACHE]);
    }
}
