<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A user's profile photo: the upload is re-drawn with GD as a centred 256 px
 * square WebP (so the circle loads fast, the photo's metadata such as GPS is
 * dropped, and nothing but pixels is kept), then saved on the public disk.
 */
final class ProfilePhoto
{
    public const SIZE = 256;

    public static function replace(User $user, UploadedFile $file): void
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['photo' => 'This image could not be read. Use a JPG, PNG or WebP photo.']);
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        // White behind transparent pixels (a PNG logo, for example).
        imagefill($square, 0, 0, (int) imagecolorallocate($square, 255, 255, 255));
        imagecopyresampled($square, $source, 0, 0, (int) (($width - $side) / 2), (int) (($height - $side) / 2), self::SIZE, self::SIZE, $side, $side);
        imagedestroy($source);

        ob_start();
        imagewebp($square, null, 82);
        $webp = (string) ob_get_clean();
        imagedestroy($square);

        $path = 'avatars/'.$user->id.'-'.Str::lower(Str::random(16)).'.webp';
        Storage::disk('public')->put($path, $webp);
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }

    public static function remove(User $user): void
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }
    }
}
