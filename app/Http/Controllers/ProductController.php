<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $filters = ['search' => trim($validated['search'] ?? ''), 'category' => $validated['category'] ?? ''];
        $query = Product::query()->where('is_active', true);
        if ($filters['search'] !== '') {
            $query->where(function ($query) use ($filters): void {
                $keyword = '%'.$filters['search'].'%';
                $query->where('name', 'like', $keyword)->orWhere('category', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)->orWhere('detail', 'like', $keyword);
            });
        }
        if ($filters['category'] !== '') {
            $query->where('category', $filters['category']);
        }
        $products = $query->catalogOrder()->paginate(12)->withQueryString();

        return response()->view($request->ajax() ? 'components.product-catalog' : 'pages.product', [
            'products' => $products,
            'categories' => Product::query()->where('is_active', true)->select('category')->distinct()->orderBy('category')->pluck('category'),
            'filters' => $filters,
        ])->header('Cache-Control', 'no-store');
    }
}
