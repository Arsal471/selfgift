<?php

namespace App\Actions\Avatars;

use App\Models\User;
use App\Support\Avatars;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChangeAvatar
{
    private const int SIDE = 256;

    public function pick(User $user, string $name): void
    {
        Validator::make(['avatar' => $name], ['avatar' => [Rule::in(Avatars::NAMES)]])->validate();

        $this->replace($user, ['avatar' => $name, 'avatar_photo' => null]);
    }

    public function photo(User $user, UploadedFile $photo): void
    {
        Validator::make(['photo' => $photo], [
            'photo' => ['image', 'mimes:jpg,png,webp', 'max:4096', 'dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000'],
        ])->validate();

        $path = 'avatars/'.Str::random(40).'.jpg';
        Storage::put($path, $this->square((string) $photo->get()));

        $this->replace($user, ['avatar_photo' => $path]);
    }

    /**
     * @param  array<string, string|null>  $changes
     */
    private function replace(User $user, array $changes): void
    {
        $old = $user->avatar_photo;
        $user->forceFill($changes)->save();

        if ($old) {
            Storage::delete($old);
        }
    }

    /**
     * Draw the photo again as a small square. Only the picture itself is kept,
     * never the location or anything else inside the file.
     */
    private function square(string $contents): string
    {
        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw ValidationException::withMessages(['photo' => __('This photo could not be read. Try another one.')]);
        }

        $side = min(imagesx($image), imagesy($image));
        $square = imagecreatetruecolor(self::SIDE, self::SIDE);
        imagefill($square, 0, 0, (int) imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled(
            $square, $image, 0, 0,
            intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2),
            self::SIDE, self::SIDE, $side, $side,
        );

        ob_start();
        imagejpeg($square, null, 88);

        return (string) ob_get_clean();
    }
}
