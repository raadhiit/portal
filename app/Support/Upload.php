<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Upload
{
    /**
     * Random file name; the extension comes from the file CONTENT, never the client name
     * (a client-supplied ".php" must not land in public/uploads).
     */
    public static function name(TemporaryUploadedFile $file): string
    {
        return Str::uuid().'.'.($file->guessExtension() ?: 'bin');
    }

    /** Validation rule: image must be square and at least $min px. */
    public static function squareImage(int $min): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($min) {
            $size = @getimagesize($value->getRealPath());
            if (! $size || $size[0] !== $size[1] || $size[0] < $min) {
                $fail("Gambar harus persegi dan minimal {$min}x{$min} px.");
            }
        };
    }
}
