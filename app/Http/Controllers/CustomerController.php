<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
        ]);
    }

    public function create()
    {
        return Inertia::render('Customers/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'date_of_birth' => 'nullable|date',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $customer = Customer::create($validated);

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['sales.items.product']);
        
        // Calculate additional stats
        $customerStats = [
            'total_spent' => $customer->total_spent,
            'total_purchases' => $customer->total_purchases,
            'average_order_value' => $customer->getAverageOrderValue(),
            'loyalty_points_value' => $customer->getLoyaltyPointsValue(),
            'recent_purchases' => $customer->sales()->latest()->limit(5)->get(),
        ];

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'stats' => $customerStats,
        ]);
    }

    public function edit(Customer $customer)
    {
        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email,' . $customer->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'date_of_birth' => 'nullable|date',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $customer->update($validated);

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    public function search(Request $request)
    {
        $query = $request->get('query');
        
        $customers = Customer::active()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'email', 'phone', 'loyalty_points', 'account_balance']);

        return response()->json($customers);
    }

    public function loyaltyHistory(Customer $customer)
    {
        $loyaltyHistory = $customer->sales()
            ->where('loyalty_points_earned', '>', 0)
            ->orWhere('loyalty_points_redeemed', '>', 0)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'total_amount', 'loyalty_points_earned', 'loyalty_points_redeemed', 'created_at']);

        return response()->json($loyaltyHistory);
    }

    public function addLoyaltyPoints(Request $request, Customer $customer)
    {
        $request->validate([
            'points' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        $customer->addLoyaltyPoints($request->points);

        return response()->json([
            'success' => true,
            'message' => $request->points . ' loyalty points added successfully.',
            'new_balance' => $customer->loyalty_points,
        ]);
    }

    public function redeemLoyaltyPoints(Request $request, Customer $customer)
    {
        $request->validate([
            'points' => 'required|integer|min:1',
        ]);

        if ($customer->redeemLoyaltyPoints($request->points)) {
            return response()->json([
                'success' => true,
                'message' => $request->points . ' loyalty points redeemed successfully.',
                'new_balance' => $customer->loyalty_points,
                'dollar_value' => $request->points / 100,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Insufficient loyalty points.',
        ], 422);
    }

    public function loyalty()
    {
        $customers = Customer::with(['sales'])
            ->orderBy('loyalty_points', 'desc')
            ->get()
            ->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'loyalty_points' => $customer->loyalty_points,
                    'account_balance' => $customer->account_balance,
                    'total_spent' => $customer->total_spent,
                    'total_purchases' => $customer->total_purchases,
                    'is_active' => $customer->is_active,
                    'last_purchase_date' => $customer->sales->max('created_at')?->format('Y-m-d'),
                ];
            });

        return Inertia::render('Customers/Loyalty', [
            'customers' => $customers,
        ]);
    }
}
