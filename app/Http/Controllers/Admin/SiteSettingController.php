<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    private const HERO_IMAGE_KEY = 'homepage_hero_image';
    private const HERO_IMAGE_DIR = 'homepage';

    public function edit()
    {
        $heroImagePath = Setting::get(self::HERO_IMAGE_KEY);

        return view('admin.settings.edit', ['heroImagePath' => $heroImagePath]);
    }

    public function update(Request $request, ImageUploadService $imageUploadService)
    {
        $request->validate([
            'hero_image' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('hero_image')) {
            $path = $imageUploadService->storeSiteImage(
                $request->file('hero_image'),
                self::HERO_IMAGE_DIR,
                Setting::get(self::HERO_IMAGE_KEY)
            );

            Setting::set(self::HERO_IMAGE_KEY, $path);
        }

        return back()->with('success', __('admin.settings_updated'));
    }

    public function destroyHeroImage(ImageUploadService $imageUploadService)
    {
        $existing = Setting::get(self::HERO_IMAGE_KEY);

        if ($existing) {
            $imageUploadService->deleteSiteImage($existing);
            Setting::set(self::HERO_IMAGE_KEY, null);
        }

        return back()->with('success', __('admin.settings_updated'));
    }
}
