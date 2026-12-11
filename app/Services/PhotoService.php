<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Crops a profile photo to a 320 × 360 passport-style JPEG and stores it
 * privately. On Laravel Cloud set PHOTO_DISK to an object-storage disk,
 * because the app's own filesystem is wiped on each deploy.
 */
class PhotoService
{
    public const WIDTH = 320;

    public const HEIGHT = 360;

    public function store(Student $student, UploadedFile $file): string
    {
        return $this->storeContents($student, (string) file_get_contents($file->getRealPath()));
    }

    /** Crop and store raw image bytes (used for photos taken from a ZIP in bulk upload). */
    public function storeContents(Student $student, string $bytes): string
    {
        $source = $bytes === '' ? false : @imagecreatefromstring($bytes);

        if (! $source) {
            throw new RuntimeException('That file is not a picture we can read. Use a JPG, PNG or WebP.');
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $target = self::WIDTH / self::HEIGHT;

        // Centre crop to the target shape, keeping a little more of the top for faces.
        if ($w / $h > $target) {
            $cropH = $h;
            $cropW = (int) round($h * $target);
            $x = (int) (($w - $cropW) / 2);
            $y = 0;
        } else {
            $cropW = $w;
            $cropH = (int) round($w / $target);
            $x = 0;
            $y = (int) max(0, ($h - $cropH) / 3);
        }

        $out = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $source, 0, 0, $x, $y, self::WIDTH, self::HEIGHT, $cropW, $cropH);

        ob_start();
        imagejpeg($out, null, 85);
        $jpeg = ob_get_clean();
        imagedestroy($out);
        imagedestroy($source);

        $path = 'photos/'.Str::slug($student->student_code).'-'.Str::random(8).'.jpg';
        $this->disk()->put($path, $jpeg);

        if ($student->photo_path) {
            $this->disk()->delete($student->photo_path);
        }

        return $path;
    }

    public function delete(Student $student): void
    {
        if ($student->photo_path) {
            $this->disk()->delete($student->photo_path);
        }
    }

    public function disk(): Filesystem
    {
        return Storage::disk(config('cafeteria.photo_disk'));
    }
}
