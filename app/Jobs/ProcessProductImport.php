<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class ProcessProductImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;
    protected $userId;
    protected $companyId;

    public function __construct(string $filePath, int $userId, int $companyId)
    {
        $this->filePath = $filePath;
        $this->userId = $userId;
        $this->companyId = $companyId;
    }

    public function handle()
    {
        try {
            $data = Excel::toArray([], $this->filePath)[0];
            $headers = array_shift($data); // Remove header row

            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            foreach ($data as $index => $row) {
                $rowNumber = $index + 2; // +2 because we removed header and arrays are 0-indexed

                try {
                    $productData = $this->mapRowToProduct($headers, $row);
                    $this->validateAndCreateProduct($productData);
                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "Row {$rowNumber}: " . $e->getMessage();
                    Log::error("Product import error on row {$rowNumber}: " . $e->getMessage());
                }
            }

            // Notify user about import completion
            $user = User::find($this->userId);
            $user->notify(new \App\Notifications\ProductImportCompleted(
                $successCount,
                $errorCount,
                $errors
            ));

        } catch (\Exception $e) {
            Log::error('Product import failed: ' . $e->getMessage());

            $user = User::find($this->userId);
            $user->notify(new \App\Notifications\ProductImportFailed($e->getMessage()));
        }

        // Clean up uploaded file
        if (file_exists($this->filePath)) {
            unlink($this->filePath);
        }
    }

    private function mapRowToProduct(array $headers, array $row): array
    {
        $mapped = [];

        foreach ($headers as $index => $header) {
            $value = $row[$index] ?? null;

            switch (strtolower(trim($header))) {
                case 'name':
                case 'product_name':
                    $mapped['name'] = $value;
                    break;
                case 'sku':
                case 'product_code':
                    $mapped['sku'] = $value;
                    break;
                case 'description':
                    $mapped['description'] = $value;
                    break;
                case 'category':
                case 'category_name':
                    $mapped['category_name'] = $value;
                    break;
                case 'price':
                case 'selling_price':
                    $mapped['price'] = floatval($value);
                    break;
                case 'cost_price':
                case 'cost':
                    $mapped['cost_price'] = floatval($value);
                    break;
                case 'stock':
                case 'quantity':
                    $mapped['stock'] = intval($value);
                    break;
                case 'min_stock':
                case 'minimum_stock':
                    $mapped['min_stock'] = intval($value);
                    break;
                case 'status':
                    $mapped['status'] = strtolower($value) === 'active' ? 'active' : 'inactive';
                    break;
            }
        }

        $mapped['company_id'] = $this->companyId;

        return $mapped;
    }

    private function validateAndCreateProduct(array $data): void
    {
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'company_id' => 'required|exists:companies,id'
        ]);

        if ($validator->fails()) {
            throw new \Exception($validator->errors()->first());
        }

        // Handle category
        if (!empty($data['category_name'])) {
            $category = Category::where('company_id', $this->companyId)
                ->where('name', $data['category_name'])
                ->first();

            if (!$category) {
                $category = Category::create([
                    'company_id' => $this->companyId,
                    'name' => $data['category_name'],
                    'slug' => \Str::slug($data['category_name']),
                    'status' => 'active',
                    'lft' => 1,
                    'rgt' => 2,
                    'depth' => 0
                ]);
            }

            $data['category_id'] = $category->id;
        }

        unset($data['category_name']);

        Product::create($data);
    }
}