<?php

namespace App\Shop;

use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A product's pictures. An upload is checked by its content (not its name), decoded and saved again as WebP in the two
 * sizes the storefront uses: the card (images/uploads/products) and the item sheet's big one (images/products-full,
 * same file name). Re-encoding also drops everything hidden in the file, such as the phone's location.
 */
final class ProductPictures
{
    public const DISK = 'site_images';

    public const MAX_KB = 12288;

    public const MAX_PER_PRODUCT = 12;

    private const MAX_PIXELS = 40_000_000;

    private const CARD_SIDE = 640;

    private const FULL_SIDE = 1400;

    private const UPLOADS = 'images/uploads/products/';

    private const FULL = 'images/products-full/';

    /**
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::MAX_KB];
    }

    public static function add(Product $product, UploadedFile $file, string $clientKey, ?int $colourId = null): ProductImage
    {
        $picture = self::decode($file);
        $name = 'up-'.Str::lower((string) Str::ulid()).'.webp';
        $files = [self::UPLOADS.$name => self::webp($picture, self::CARD_SIDE, 84), self::FULL.$name => self::webp($picture, self::FULL_SIDE, 86)];

        foreach ($files as $path => $bytes) {
            if (! Storage::disk(self::DISK)->put($path, $bytes, 'public')) {
                throw ValidationException::withMessages(['image' => __('admin.product.image_not_saved')]);
            }
        }

        try {
            return DB::transaction(function () use ($product, $name, $clientKey, $colourId): ProductImage {
                Product::whereKey($product->id)->lockForUpdate()->first();

                if ($product->images()->count() >= self::MAX_PER_PRODUCT) {
                    throw ValidationException::withMessages(['image' => __('admin.product.too_many_images', ['n' => self::MAX_PER_PRODUCT])]);
                }

                $image = $product->images()->create([
                    'path' => self::UPLOADS.$name,
                    'option_value_id' => $colourId,
                    'sort' => (int) $product->images()->max('sort') + 1,
                    'client_key' => $clientKey,
                ]);

                if ($product->images()->where('is_main', true)->doesntExist()) {
                    self::makeMain($product, $image);
                }

                return $image->refresh();
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete(array_keys($files));

            throw $e;
        }
    }

    public static function makeMain(Product $product, ProductImage $image): void
    {
        $product->images()->where('is_main', true)->whereKeyNot($image->id)->update(['is_main' => false]);
        $image->update(['is_main' => true]);
        $product->update(['image' => $image->path]);
    }

    /**
     * Removes a picture; the next one becomes the main. Only uploaded files are deleted from the disk, never the
     * shop's original photos.
     */
    public static function remove(ProductImage $image): void
    {
        $product = $image->product;

        DB::transaction(function () use ($product, $image): void {
            $wasMain = $image->is_main;
            $image->delete();

            if ($wasMain) {
                $next = $product->images()->first();
                $next ? self::makeMain($product, $next) : $product->update(['image' => null]);
            }
        });

        if (str_starts_with($image->path, self::UPLOADS)) {
            Storage::disk(self::DISK)->delete([$image->path, self::FULL.basename($image->path)]);
        }
    }

    public static function fullUrl(string $path): string
    {
        $full = self::FULL.basename($path);

        return asset(Storage::disk(self::DISK)->exists($full) ? $full : $path);
    }

    private static function decode(UploadedFile $file): GdImage
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $size = @getimagesizefromstring($bytes);
        $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

        if (! $size || ! in_array($size[2], $allowed, true)) {
            throw ValidationException::withMessages(['image' => __('admin.product.image_type')]);
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['image' => __('admin.product.image_too_big')]);
        }

        $picture = @imagecreatefromstring($bytes);

        if (! $picture) {
            throw ValidationException::withMessages(['image' => __('admin.product.image_type')]);
        }

        // Phones save the photo as the sensor saw it and note the turn in EXIF
        $turn = $size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            ? match (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) {
                3 => 180, 6 => 270, 8 => 90, default => 0,
            }
        : 0;

        return $turn ? imagerotate($picture, $turn, 0) : $picture;
    }

    private static function webp(GdImage $picture, int $side, int $quality): string
    {
        $scale = min(1, $side / max(imagesx($picture), imagesy($picture)));
        $width = max(1, (int) round(imagesx($picture) * $scale));
        $height = max(1, (int) round(imagesy($picture) * $scale));

        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $picture, 0, 0, 0, 0, $width, $height, imagesx($picture), imagesy($picture));

        ob_start();
        imagewebp($copy, null, $quality);

        return (string) ob_get_clean();
    }
}
