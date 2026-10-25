<?php

namespace App\Models;

use Database\Factories\SliderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['image_path', 'mobile_path', 'link', 'status', 'position'])]
class Slider extends Model
{
    /** @use HasFactory<SliderFactory> */
    use HasFactory;

    /**
     * A slide is either in the run or held back.
     */
    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_INACTIVE = 'inactive';

    /**
     * The wide banner: cropped to 1920 x 640 (3:1) and stored as WebP.
     */
    public const int BANNER_WIDTH = 1920;

    public const int BANNER_HEIGHT = 640;

    /**
     * The phone banner: cropped square, 1080 x 1080, so a phone never has to crop a
     * wide desktop banner down to a strip.
     */
    public const int MOBILE_WIDTH = 1080;

    public const int MOBILE_HEIGHT = 1080;

    /**
     * The small copy the list renders, written beside the banner in the same upload.
     */
    public const int THUMB_WIDTH = 480;

    public const int THUMB_HEIGHT = 160;

    public const string IMAGE_DIRECTORY = 'sliders';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * The statuses a slide can hold.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [self::STATUS_ACTIVE, self::STATUS_INACTIVE];
    }

    /**
     * Whether the slide is in the run.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * The stored banner, cropped to BANNER_WIDTH by BANNER_HEIGHT and encoded as WebP.
     */
    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    /**
     * The phone banner, or the wide one for a slide saved before the split.
     */
    public function mobileUrl(): string
    {
        return $this->mobile_path !== null
            ? Storage::disk('public')->url($this->mobile_path)
            : $this->imageUrl();
    }

    public function hasMobileImage(): bool
    {
        return $this->mobile_path !== null;
    }

    /**
     * The small copy of the banner, for the list. Derived from the banner's path, so the
     * pair is always written and deleted together and neither can go missing alone.
     */
    public function thumbUrl(): string
    {
        return Storage::disk('public')->url(self::thumbPathFor($this->image_path));
    }

    /**
     * A thumbnail's path, derived from its banner's.
     */
    public static function thumbPathFor(string $path): string
    {
        return Str::replaceLast('.webp', '-thumb.webp', $path);
    }
}
