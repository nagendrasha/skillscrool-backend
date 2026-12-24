<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * List active categories with pagination support.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $categories = Category::query()
            ->active()
            ->orderBy('name')
            ->paginate($perPage);

        return $this->paginatedResponse(
            $categories,
            CategoryResource::class,
            'Categories retrieved successfully'
        );
    }
}
