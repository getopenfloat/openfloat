<?php

namespace App\Support;

class Thumbnail
{
    /**
     * The 128px copy of a catalogue image (public/images/catalogue/thumbs), for small icons and rows.
     * Any other image is returned as it is.
     */
    public static function url(?string $image): ?string
    {
        if ($image && str_starts_with($image, '/images/catalogue/')) {
            $thumbnail = '/images/catalogue/thumbs/'.basename($image);
            if (is_file(public_path($thumbnail))) {
                return $thumbnail;
            }
        }

        return $image;
    }
}
