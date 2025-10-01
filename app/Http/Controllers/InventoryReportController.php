<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportController extends Controller
{
    public function reorderCsv(Request $request)
    {
        $products = Product::with('distributor')
            ->whereRaw('stock_quantity <= low_stock_threshold')
            ->orderBy('stock_quantity', 'asc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="reorder_report.csv"',
        ];

        $columns = [
            'Product Name', 'SKU', 'Current Stock', 'Threshold', 'Distributor', 'Cost Price', 'Estimated Reorder Qty', 'Estimated Reorder Cost'
        ];

        $callback = function() use ($products, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($products as $product) {
                $reorderQty = max($product->low_stock_threshold - $product->stock_quantity, 0);
                $reorderCost = $reorderQty * $product->cost_price;
                fputcsv($file, [
                    $product->name,
                    $product->sku,
                    $product->stock_quantity,
                    $product->low_stock_threshold,
                    $product->distributor ? $product->distributor->name : '',
                    $product->cost_price,
                    $reorderQty,
                    $reorderCost,
                ]);
            }
            fclose($file);
        };

        return new StreamedResponse($callback, 200, $headers);
    }
}
