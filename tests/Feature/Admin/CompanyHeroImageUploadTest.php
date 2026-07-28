<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyHeroImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_uploading_a_hero_image_creates_a_company_image_with_hero_type(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero.jpg'),
            ])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_images', [
            'company_id' => $company->id,
            'type'       => 'hero',
        ]);
    }

    public function test_reuploading_a_hero_image_replaces_rather_than_duplicates(): void
    {
        Storage::fake('public');

        $company = Company::factory()->create();

        $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero1.jpg'),
            ])
        );

        $this->actingAs($this->admin())->put(
            route('admin.companies.update', $company),
            array_merge($this->minimalCompanyData($company), [
                'hero' => UploadedFile::fake()->image('hero2.jpg'),
            ])
        );

        $this->assertEquals(1, CompanyImage::where('company_id', $company->id)->where('type', 'hero')->count());
    }

    private function minimalCompanyData(Company $company): array
    {
        return [
            'company_name' => $company->company_name,
        ];
    }
}
