<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DistributorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $distributors = Distributor::query()
            ->withCount('products')
            ->when(request('search'), function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('product_type', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Distributors/Index', [
            'distributors' => $distributors,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Distributors/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:distributors,code',
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|unique:distributors,email',
            'phone' => 'required|string|max:20',
            'alt_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        // Combine address fields
        $validated['address'] = implode(', ', array_filter([
            $validated['address'],
            $validated['city'],
            $validated['state'],
            $validated['zip_code'],
            $validated['country']
        ]));

        // Set contact info from contact person
        $validated['contact_info'] = $validated['contact_person'];
        
        // Set default product type if not provided
        $validated['product_type'] = 'general';

        // Remove fields not in fillable
        unset(
            $validated['city'],
            $validated['state'],
            $validated['zip_code'],
            $validated['country'],
            $validated['contact_person'],
            $validated['payment_terms'],
            $validated['credit_limit'],
            $validated['notes'],
            $validated['alt_phone']
        );

        $distributor = Distributor::create($validated);

        return redirect()->route('distributors.index')
            ->with('success', 'Distributor created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Distributor $distributor)
    {
        return Inertia::render('Distributors/Show', [
            'distributor' => $distributor,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Distributor $distributor)
    {
        return Inertia::render('Distributors/Edit', [
            'distributor' => $distributor,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Distributor $distributor)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:distributors,code,' . $distributor->id,
            'contact_person' => 'required|string|max:255',
            'email' => 'required|email|unique:distributors,email,' . $distributor->id,
            'phone' => 'required|string|max:20',
            'alt_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        // Combine address fields
        $validated['address'] = implode(', ', array_filter([
            $validated['address'],
            $validated['city'],
            $validated['state'],
            $validated['zip_code'],
            $validated['country']
        ]));

        // Set contact info from contact person
        $validated['contact_info'] = $validated['contact_person'];
        
        // Set default product type if not provided
        $validated['product_type'] = 'general';

        // Remove fields not in fillable
        unset(
            $validated['city'],
            $validated['state'],
            $validated['zip_code'],
            $validated['country'],
            $validated['contact_person'],
            $validated['payment_terms'],
            $validated['credit_limit'],
            $validated['notes'],
            $validated['alt_phone']
        );

        $distributor->update($validated);

        return redirect()->route('distributors.index')
            ->with('success', 'Distributor updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Distributor $distributor)
    {
        $distributor->delete();

        return redirect()->route('distributors.index')
            ->with('success', 'Distributor deleted successfully.');
    }
}
