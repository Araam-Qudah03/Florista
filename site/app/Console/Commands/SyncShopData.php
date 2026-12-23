<?php

namespace App\Console\Commands;

use GdImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * One-way bridge from the project's sources of truth into the site:
 *   ../data/menu.json   -> database/data/menu.json    (read by CatalogSeeder)
 *   ../data/scenes.json -> resources/data/scenes.json (the home page texts and story)
 *   ../assets/          -> public/images/              (web-sized WebP made with PHP GD; originals untouched)
 *
 * JO LION made its web images with macOS sips; this Windows build uses the GD extension, so it runs on any
 * PHP host. The copies are committed, so a server never needs the project folders.
 */
#[Signature('shop:sync-data {--no-images : Copy the JSON files only} {--force : Rebuild images that already exist}')]
#[Description('Copy menu.json, scenes.json and web-sized images from the project folders into the site')]
class SyncShopData extends Command
{
    private const QUALITY = 80;

    private int $made = 0;

    private int $kept = 0;

    public function handle(): int
    {
        $data = config('shop.project_data_path');

        if (! is_dir($data)) {
            $this->error("Project data folder not found: {$data}");

            return self::FAILURE;
        }

        $this->copyFile("{$data}/menu.json", config('shop.menu_json'));
        $this->copyFile("{$data}/scenes.json", config('shop.story.path'));

        if (! $this->option('no-images')) {
            if (! function_exists('imagewebp')) {
                $this->error('The PHP GD extension with WebP support is required for images.');

                return self::FAILURE;
            }
            $this->syncImages();
        }

        $this->info('Done. Run `php artisan db:seed` to load the catalogue.');

        return self::SUCCESS;
    }

    private function copyFile(string $from, string $to): void
    {
        File::ensureDirectoryExists(dirname($to));
        File::copy($from, $to);
        $this->line('  '.basename($from).' → '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $to));
    }

    private function syncImages(): void
    {
        $assets = config('shop.project_assets_path');
        $root = dirname($assets);
        $menu = json_decode(File::get(config('shop.menu_json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($menu['products'] as $product) {
            if ($product['image']) {
                $this->fit("{$root}/{$product['image']}", public_path("images/products/{$product['id']}.webp"), 480);
            }
        }

        foreach ($menu['categories'] as $category) {
            if (! $category['id']) {
                continue;
            }
            if ($category['image']) {
                // Photo tile for the home page and the categories grid (3:4)
                $this->cover("{$root}/{$category['image']}", public_path("images/categories/{$category['id']}.webp"), 420, 560);
            }
            if ($category['image_menu_tab']) {
                // Round image for tabs and the drawer
                $this->cover("{$root}/{$category['image_menu_tab']}", public_path("images/categories/{$category['id']}-tab.webp"), 160, 160);
            }
        }

        // Design images approved in the prototype (copied into assets/site), and the platform banners
        $this->copyAsIs("{$assets}/site", public_path('images/site'));
        $this->fit("{$assets}/site/favicon.png", public_path('favicon.png'), 64, 'png');
        foreach (['about-hero', 'about-image', 'contact-hero', 'home-about-bg', 'footer-bg'] as $banner) {
            $this->fit("{$assets}/banners/{$banner}.jpg", public_path("images/banners/{$banner}.webp"), 1600);
        }

        $this->line("  images → public/images: {$this->made} made, {$this->kept} already up to date");
    }

    /**
     * Copies files that are already web-ready (sizes chosen in the prototype).
     */
    private function copyAsIs(string $from, string $to): void
    {
        File::ensureDirectoryExists($to);
        foreach (File::files($from) as $file) {
            File::copy($file->getPathname(), $to.'/'.$file->getFilename());
            $this->made++;
        }
    }

    /**
     * Scales the image down so its width is at most $maxWidth, keeping the proportions.
     */
    private function fit(string $from, string $to, int $maxWidth, string $format = 'webp'): void
    {
        $source = $this->open($from, $to);
        if (! $source) {
            return;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxWidth / $width);
        $target = $this->canvas((int) round($width * $scale), (int) round($height * $scale));
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        $this->save($target, $to, $format);
    }

    /**
     * Crops the centre of the image to the target proportions, then scales it to exactly $width × $height.
     */
    private function cover(string $from, string $to, int $width, int $height): void
    {
        $source = $this->open($from, $to);
        if (! $source) {
            return;
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = max($width / $sourceWidth, $height / $sourceHeight);
        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);
        $target = $this->canvas($width, $height);
        imagecopyresampled(
            $target, $source, 0, 0,
            (int) (($sourceWidth - $cropWidth) / 2), (int) (($sourceHeight - $cropHeight) / 2),
            $width, $height, $cropWidth, $cropHeight,
        );

        $this->save($target, $to, 'webp');
    }

    private function open(string $from, string $to): ?GdImage
    {
        if (! is_file($from)) {
            $this->warn("  missing: {$from}");

            return null;
        }

        if (! $this->option('force') && is_file($to) && filemtime($to) >= filemtime($from)) {
            $this->kept++;

            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($from));

        if (! $image) {
            $this->warn("  could not read: {$from}");

            return null;
        }

        return $image;
    }

    private function canvas(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function save(GdImage $image, string $to, string $format): void
    {
        File::ensureDirectoryExists(dirname($to));
        $format === 'png' ? imagepng($image, $to, 9) : imagewebp($image, $to, self::QUALITY);
        $this->made++;
    }
}
