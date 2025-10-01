<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Validators\Failure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ProductsImport implements ToCollection, WithHeadingRow, SkipsOnFailure
{
    use SkipsFailures;

    protected $importedCount = 0;
    protected $failedCount = 0;

    /**
     * Handle validation failures (required by SkipsOnFailure)
     */
    public function onFailure(Failure ...$failures)
    {
        $this->failedCount += count($failures);
        foreach ($failures as $failure) {
            Log::warning('Product import validation failed', [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
                'values' => $failure->values(),
            ]);
        }
    }

    /**
     * Process the collection of rows
     */
    public function collection(Collection $rows)
    {
        Log::info('Starting product import', ['total_rows' => count($rows)]);

        foreach ($rows as $index => $row) {
            // Convert row to array and log it
            $rowArray = $row->toArray();
            Log::info('Processing row ' . ($index + 1), ['row' => $rowArray]);

            // Skip empty rows
            if (empty($rowArray['name']) && empty($rowArray['sku'])) {
                Log::info('Skipping empty row ' . ($index + 1));
                continue;
            }

            // Prepare data with proper type conversion
            $data = [
                'name' => trim($rowArray['name'] ?? ''),
                'brand' => trim($rowArray['brand'] ?? ''),
                'sku' => trim($rowArray['sku'] ?? ''),
                'barcode' => !empty($rowArray['barcode']) ? trim($rowArray['barcode']) : null,
                'distributor_id' => $this->parseInt($rowArray['distributor_id'] ?? null),
                'cost_price' => $this->parseFloat($rowArray['cost_price'] ?? 0),
                'sale_price' => $this->parseFloat($rowArray['sale_price'] ?? 0),
                'stock_quantity' => $this->parseInt($rowArray['stock_quantity'] ?? 0),
                'low_stock_threshold' => $this->parseInt($rowArray['low_stock_threshold'] ?? 0),
                'description' => trim($rowArray['description'] ?? ''),
                'is_active' => $this->parseBoolean($rowArray['is_active'] ?? true),
            ];

            Log::info('Prepared data for row ' . ($index + 1), ['data' => $data]);

            // Validate the data
            $validator = Validator::make($data, $this->rules());

            if ($validator->fails()) {
                $this->failedCount++;
                Log::warning('Product validation failed for row ' . ($index + 1), [
                    'data' => $data,
                    'errors' => $validator->errors()->toArray()
                ]);
                continue;
            }

            // Create and save the product
            try {
                $product = Product::create($data);
                $this->importedCount++;
                Log::info('Product created successfully', [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name
                ]);
            } catch (\Exception $e) {
                $this->failedCount++;
                Log::error('Failed to create product for row ' . ($index + 1), [
                    'data' => $data,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        Log::info('Import completed', [
            'imported' => $this->importedCount,
            'failed' => $this->failedCount,
            'total_rows' => count($rows)
        ]);
    }

    /**
     * Parse string to integer
     */
    private function parseInt($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        return (int) $value;
    }

    /**
     * Parse string to float
     */
    private function parseFloat($value)
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float) $value;
    }

    /**
     * Parse string to boolean
     */
    private function parseBoolean($value)
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        $lowerValue = strtolower(trim($value));
        return in_array($lowerValue, ['true', '1', 'yes', 'on']);
    }

    public function getImportedCount()
    {
        return $this->importedCount;
    }

    public function getFailedCount()
    {
        return $this->failedCount;
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku',
            'barcode' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (!empty($value) && Product::where('barcode', $value)->exists()) {
                        $fail('The barcode has already been taken.');
                    }
                },
            ],
            'distributor_id' => 'required|integer|exists:distributors,id',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Custom validation messages for user-friendly errors
     */
    public function customValidationMessages()
    {
        return [
            'name.required' => 'Product name is required.',
            'sku.required' => 'SKU is required.',
            'sku.unique' => 'SKU must be unique.',
            'barcode.unique' => 'Barcode must be unique.',
            'distributor_id.required' => 'Distributor ID is required.',
            'distributor_id.exists' => 'Distributor ID does not exist.',
            'distributor_id.integer' => 'Distributor ID must be a number.',
            'cost_price.required' => 'Cost price is required.',
            'cost_price.numeric' => 'Cost price must be a number.',
            'sale_price.required' => 'Sale price is required.',
            'sale_price.numeric' => 'Sale price must be a number.',
            'stock_quantity.required' => 'Stock quantity is required.',
            'stock_quantity.integer' => 'Stock quantity must be an integer.',
            'low_stock_threshold.required' => 'Low stock threshold is required.',
            'low_stock_threshold.integer' => 'Low stock threshold must be an integer.',
        ];
    }
}
