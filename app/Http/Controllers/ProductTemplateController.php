<?php

namespace App\Http\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\Log;

class ProductTemplateController extends Controller
{
    public function download()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $headers = [
            'A1' => 'name',
            'B1' => 'brand',
            'C1' => 'sku',
            'D1' => 'barcode',
            'E1' => 'distributor_id',
            'F1' => 'cost_price',
            'G1' => 'sale_price',
            'H1' => 'stock_quantity',
            'I1' => 'low_stock_threshold',
            'J1' => 'description',
            'K1' => 'is_active',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Example rows with proper data types
        $samples = [
            [
                'Product A', 'BrandX', 'SKU001', '1234567890123', 1, 9.99, 14.99, 50, 5, 'First sample product', 'TRUE'
            ],
            [
                'Product B', 'BrandY', 'SKU002', '9876543210987', 2, 20.00, 30.00, 200, 20, 'Second sample product', 'TRUE'
            ],
        ];
        foreach ($samples as $i => $row) {
            foreach (range('A', 'K') as $j => $col) {
                $sheet->setCellValue($col . (2 + $i), $row[$j]);
            }
        }

        // Auto-size columns
        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Stream the file directly to the browser. Clean any output buffers first to avoid corrupting the binary stream.
        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                while (ob_get_level()) {
                    ob_end_clean();
                }

                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            } catch (\Throwable $e) {
                // Log errors and rethrow so Laravel can handle the exception during development
                Log::error('Failed to stream product template: ' . $e->getMessage());
                throw $e;
            }
        }, 'product_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-cache, must-revalidate'
        ]);
    }

    /**
     * Preview uploaded Excel file (returns first rows as JSON)
     */
    public function preview() 
    {
        $file = request()->file('file');
        if (! $file || ! $file->isValid()) {
            return response()->json(['error' => 'No valid file uploaded'], 422);
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();

            $rows = [];
            $highestRow = min($sheet->getHighestRow(), 11); // header + 10 rows
            $highestColumn = $sheet->getHighestColumn();
            $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

            // Read header
            $headers = [];
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $headers[] = (string) $sheet->getCellByColumnAndRow($col, 1)->getValue();
            }

            for ($row = 2; $row <= $highestRow; $row++) {
                $rowData = [];
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $rowData[$headers[$col - 1] ?? "col{$col}"] = $sheet->getCellByColumnAndRow($col, $row)->getValue();
                }
                $rows[] = $rowData;
            }

            return response()->json(['headers' => $headers, 'rows' => $rows]);
        } catch (\Throwable $e) {
            Log::error('Preview failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to read file'], 500);
        }
    }
}