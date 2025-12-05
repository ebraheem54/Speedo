<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\CreateProductRequest;
use App\Http\Requests\Products\UpdateProductRequest;
use App\Http\Requests\Search\SearchRequset;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use App\Services\SearchService;
use Exception;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected $productService;
    protected $searchService;

    public function __construct(ProductService $productService, SearchService $searchService)
    {
        $this->productService = $productService;
        $this->searchService = $searchService;
    }

    public function index()
    {
        return Product::all();
    }

    public function show(Request $request, $id)
    {

        try {
            $product = $this->productService->getProductDetails($id);

            return response()->json([
                'message' => 'Product details..',
                'data' => $product,
            ], 200);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    // create a product
    public function store(CreateProductRequest $request)
    {
        try {
            $product = $this->productService->createProduct($request->validated());

            return response()->json([
                'message' => 'Product created successfully',
                'product' => $product
            ], 201);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(UpdateProductRequest $request, $id)
    {
        try {
            $data = array_filter($request->validated());
            $product = Product::findOrFail($id);
            if (empty($data)) {
                return response()->json([
                    'error' => 'No data provided for update.',
                ], 400);
            }
            $product = $this->productService->updateProduct($data, $product);
            return response()->json([
                'message' => 'Product updated successfully',
                'product' => $product
            ], 200);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $this->productService->deleteProduct($id);
            return response()->json(['message' => 'Product deleted successfully.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function search(SearchRequset $request)
    {
        $results = $this->searchService->search($request->input('query'));

        return response()->json($results);
    }

    public function getProductsByCategory(Category $category)
    {
        // Get products belonging to the category
        $products = Product::where('category_id', $category->id)->get();

        return response()->json([
            'category' => $category,
            'products' => $products,
        ]);
    }

}
