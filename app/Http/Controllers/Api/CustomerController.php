<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\MessageSchedule;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $customers = Customer::with('messageSchedules')->get();
        
        return response()->json([
            'message' => 'Customers retrieved successfully',
            'customers' => $customers,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:32',
            'visited_at' => 'nullable|date',
        ]);

        $data['visited_at'] = $data['visited_at'] ?? now();

        $customer = Customer::create($data);

        // Create schedules: 1 day review, 7 day promo
        MessageSchedule::create([
            'customer_id' => $customer->id,
            'type' => 'review_1d',
            'payload' => null,
            'scheduled_at' => now()->addDay(),
            'status' => 'pending',
        ]);

        MessageSchedule::create([
            'customer_id' => $customer->id,
            'type' => 'promo_7d',
            'payload' => [
                'message' => 'Jangan lepaskan promosi minggu ini! 🎉',
                'image_url' => config('services.whatsapp.promo_image_url'),
            ],
            'scheduled_at' => now()->addDays(7),
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Customer recorded and schedules created',
            'customer' => $customer,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $customer = Customer::with('messageSchedules')->find($id);
        
        if (!$customer) {
            return response()->json([
                'message' => 'Customer not found'
            ], 404);
        }
        
        return response()->json([
            'message' => 'Customer retrieved successfully',
            'customer' => $customer,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
