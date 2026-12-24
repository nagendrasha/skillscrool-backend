<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the initial SkillScroll categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Technology',
                'slug' => 'technology',
                'description' => 'Coding, AI, software tools, gadgets, and tech tips in bite-sized videos.',
                'thumbnail' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Education',
                'slug' => 'education',
                'description' => 'Quick lessons, study hacks, exam prep, and foundational concepts.',
                'thumbnail' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Fitness',
                'slug' => 'fitness',
                'description' => 'Workouts, mobility routines, nutrition guidance, and healthy habits.',
                'thumbnail' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Finance',
                'slug' => 'finance',
                'description' => 'Personal finance, budgeting, investing basics, and money management.',
                'thumbnail' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Creativity',
                'slug' => 'creativity',
                'description' => 'Design, photography, storytelling, music, and creative workflows.',
                'thumbnail' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Lifestyle',
                'slug' => 'lifestyle',
                'description' => 'Productivity, communication skills, mindfulness, and daily growth.',
                'thumbnail' => null,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
