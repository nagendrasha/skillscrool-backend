<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_only_active_categories_with_expected_structure(): void
    {
        $activeOne = Category::factory()->create([
            'name' => 'Technology',
            'slug' => 'technology',
            'is_active' => true,
        ]);
        $activeTwo = Category::factory()->create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_active' => true,
        ]);
        $inactive = Category::factory()->inactive()->create([
            'name' => 'Archived Topic',
            'slug' => 'archived-topic',
        ]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Categories retrieved successfully',
                'data' => [
                    'pagination' => [
                        'total' => 2,
                        'current_page' => 1,
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'items' => [
                        '*' => ['id', 'name', 'slug', 'description', 'thumbnail'],
                    ],
                    'pagination' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
                ],
            ]);

        $returnedIds = collect($response->json('data.items'))->pluck('id')->all();

        $this->assertContains($activeOne->id, $returnedIds);
        $this->assertContains($activeTwo->id, $returnedIds);
        $this->assertNotContains($inactive->id, $returnedIds);
    }

    public function test_categories_endpoint_supports_pagination(): void
    {
        Category::factory()->count(5)->create(['is_active' => true]);

        $response = $this->getJson('/api/v1/categories?per_page=2&page=2');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'pagination' => [
                        'current_page' => 2,
                        'last_page' => 3,
                        'per_page' => 2,
                        'total' => 5,
                        'from' => 3,
                        'to' => 4,
                    ],
                ],
            ]);

        $this->assertCount(2, $response->json('data.items'));
    }

    public function test_category_seeder_seeds_six_initial_categories_idempotently(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 6);

        $expectedSlugs = ['technology', 'education', 'fitness', 'finance', 'creativity', 'lifestyle'];
        foreach ($expectedSlugs as $slug) {
            $this->assertDatabaseHas('categories', [
                'slug' => $slug,
                'is_active' => true,
            ]);
        }
    }
}
