<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::with(['category', 'company']);

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by stock status
        if ($request->has('stock_status')) {
            switch ($request->stock_status) {
                case 'in_stock':
                    $query->where('stock', '>', 0);
                    break;
                case 'out_of_stock':
                    $query->where('stock', '<=', 0);
                    break;
                case 'low_stock':
                    $query->whereRaw('stock <= min_stock');
                    break;
            }
        }

        // Search by name, SKU, or description
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Price range filter
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Sort options
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $products = $query->paginate(15);

        return response()->json($products);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
            'attributes' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'image|max:2048'
        ]);

        $productData = $request->only([
            'name',
            'sku',
            'description',
            'category_id',
            'price',
            'cost_price',
            'stock',
            'min_stock',
            'status',
            'attributes'
        ]);

        $productData['company_id'] = auth()->user()->company_id;

        // Handle image uploads
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('products', 'public');
                $imagePaths[] = $path;
            }
            $productData['images'] = $imagePaths;
        }

        $product = Product::create($productData);

        return response()->json([
            'message' => 'Product created successfully',
            'product' => $product->load(['category', 'company'])
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        $product->load(['category', 'company']);

        return response()->json($product);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'sku' => 'sometimes|string|max:100|unique:products,sku,' . $product->id,
            'description' => 'sometimes|nullable|string',
            'category_id' => 'sometimes|nullable|exists:categories,id',
            'price' => 'sometimes|numeric|min:0',
            'cost_price' => 'sometimes|nullable|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'min_stock' => 'sometimes|nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive,out_of_stock',
            'attributes' => 'sometimes|nullable|array',
            'images' => 'sometimes|nullable|array',
            'images.*' => 'image|max:2048'
        ]);

        $productData = $request->only([
            'name',
            'sku',
            'description',
            'category_id',
            'price',
            'cost_price',
            'stock',
            'min_stock',
            'status',
            'attributes'
        ]);

        // Handle image uploads
        if ($request->hasFile('images')) {
            // Delete old images
            if ($product->images) {
                foreach ($product->images as $oldImage) {
                    Storage::disk('public')->delete($oldImage);
                }
            }

            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('products', 'public');
                $imagePaths[] = $path;
            }
            $productData['images'] = $imagePaths;
        }

        $product->update($productData);

        return response()->json([
            'message' => 'Product updated successfully',
            'product' => $product->fresh(['category', 'company'])
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        // Delete product images
        if ($product->images) {
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image);
            }
        }

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully'
        ]);
    }

    public function updateStock(Request $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $request->validate([
            'stock' => 'required|integer|min:0',
            'operation' => 'required|in:set,add,subtract'
        ]);

        switch ($request->operation) {
            case 'set':
                $product->stock = $request->stock;
                break;
            case 'add':
                $product->stock += $request->stock;
                break;
            case 'subtract':
                $product->stock = max(0, $product->stock - $request->stock);
                break;
        }

        // Update status based on stock
        if ($product->stock <= 0) {
            $product->status = 'out_of_stock';
        } elseif ($product->status === 'out_of_stock') {
            $product->status = 'active';
        }

        $product->save();

        return response()->json([
            'message' => 'Stock updated successfully',
            'product' => $product->fresh()
        ]);
    }

    public function bulkImport(Request $request): JsonResponse
    {
        $this->authorize('import', Product::class);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240' // 10MB max
        ]);

        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('imports', $fileName, 'local');
        $fullPath = storage_path('app/' . $filePath);

        // Dispatch job for background processing
        \App\Jobs\ProcessProductImport::dispatch(
            $fullPath,
            auth()->id(),
            auth()->user()->company_id
        );

        return response()->json([
            'message' => 'File uploaded successfully. Import is being processed in the background.',
            'file_name' => $fileName
        ]);
    }

    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $headers = [
            'name',
            'sku',
            'description',
            'category',
            'price',
            'cost_price',
            'stock',
            'min_stock',
            'status'
        ];

        $sampleData = [
            [
                'Sample Product 1',
                'SKU001',
                'This is a sample product description',
                'Electronics',
                '99.99',
                '75.00',
                '100',
                '10',
                'active'
            ],
            [
                'Sample Product 2',
                'SKU002',
                'Another sample product',
                'Clothing',
                '49.99',
                '30.00',
                '50',
                '5',
                'active'
            ]
        ];

        $csvContent = implode(',', $headers) . "\n";
        foreach ($sampleData as $row) {
            $csvContent .= implode(',', $row) . "\n";
        }

        $fileName = 'product_import_template.csv';
        $tempFile = tempnam(sys_get_temp_dir(), 'product_template');
        file_put_contents($tempFile, $csvContent);

        return response()->download($tempFile, $fileName)->deleteFileAfterSend();
    }

    public function categories(): JsonResponse
    {
        $categories = Category::active()
            ->orderBy('lft')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'full_name' => $category->full_name,
                    'depth' => $category->depth,
                    'parent_id' => $category->parent_id
                ];
            });

        return response()->json($categories);
    }
}