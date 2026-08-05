<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    private const LOGO_DIR    = 'logos';
    private const GALLERY_DIR = 'gallery';
    private const HERO_DIR    = 'hero';
    private const DISK        = 'public';

    /**
     * Store a logo file and return the relative path.
     * Deletes the old logo from disk if one exists.
     */
    public function storeLogo(UploadedFile $file, Company $company): string
    {
        if ($company->logo_path) {
            Storage::disk(self::DISK)->delete($company->logo_path);
        }

        $filename = self::LOGO_DIR . '/' . $company->id . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();

        Storage::disk(self::DISK)->putFileAs('', $file, $filename);

        return $filename;
    }

    /**
     * Store multiple gallery images for a company.
     * Returns the created CompanyImage models.
     */
    public function storeGalleryImages(array $files, Company $company, int $startOrder = 0): void
    {
        foreach ($files as $index => $file) {
            /** @var UploadedFile $file */
            $filename = self::GALLERY_DIR
                . '/' . $company->id
                . '_' . Str::random(10)
                . '.' . $file->getClientOriginalExtension();

            Storage::disk(self::DISK)->putFileAs('', $file, $filename);

            $company->images()->create([
                'image_path' => $filename,
                'type'       => 'gallery',
                'sort_order' => $startOrder + $index,
                'is_visible' => true,
            ]);
        }
    }

    /**
     * Store (or replace) a company's single hero image.
     */
    public function storeHeroImage(UploadedFile $file, Company $company): CompanyImage
    {
        $existing = $company->images()->where('type', 'hero')->first();

        if ($existing) {
            Storage::disk(self::DISK)->delete($existing->image_path);
        }

        $filename = self::HERO_DIR . '/' . $company->id . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();

        Storage::disk(self::DISK)->putFileAs('', $file, $filename);

        return $company->images()->updateOrCreate(
            ['type' => 'hero'],
            ['image_path' => $filename, 'sort_order' => 0, 'is_visible' => true]
        );
    }

    /**
     * Store a standalone site-wide image (not tied to a Company), e.g. the
     * homepage hero banner. Deletes the previous file if one is passed in.
     */
    public function storeSiteImage(UploadedFile $file, string $subdir, ?string $existingPath = null): string
    {
        if ($existingPath) {
            Storage::disk(self::DISK)->delete($existingPath);
        }

        $filename = $subdir . '/' . Str::random(12) . '.' . $file->getClientOriginalExtension();

        Storage::disk(self::DISK)->putFileAs('', $file, $filename);

        return $filename;
    }

    /**
     * Delete a standalone site-wide image (see storeSiteImage) from disk.
     */
    public function deleteSiteImage(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Delete a gallery image from disk and database.
     */
    public function deleteImage(CompanyImage $image): void
    {
        Storage::disk(self::DISK)->delete($image->image_path);
        $image->delete();
    }

    /**
     * Delete all images for a company (logo + gallery).
     */
    public function deleteAll(Company $company): void
    {
        if ($company->logo_path) {
            Storage::disk(self::DISK)->delete($company->logo_path);
        }

        foreach ($company->images as $image) {
            Storage::disk(self::DISK)->delete($image->image_path);
        }

        $company->images()->delete();
    }
}
