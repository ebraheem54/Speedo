<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DriverController extends Controller
{
    // Change the status for the order
    public function changeOrderStatus(Request $request, $orderId)
    {
        // Validate the request
        $request->validate([
            'status' => 'required|string|in:picked_up,delivered',
        ]);

        // Find the order or fail
        $order = Order::findOrFail($orderId);

        // Get the authenticated driver
        $driver = Auth::user();

        // Check if the order's driver_id matches the logged-in driver's ID
        if ($order->driver_id !== $driver->id) {
            return response()->json([
                'message' => 'Unauthorized: This order does not belong to you.',
            ], 403);
        }

        // Update the order status
        $order->status = $request->status;
        $order->save();

        // If the status is 'delivered', set the driver's is_available to true
        if ($request->status === 'delivered') {
            $driver->is_available = true;
            $driver->save();
        }

        // Return a success response
        return response()->json([
            'message' => 'Order status updated successfully.',
            'order' => $order,
            'driver' => $driver
        ], 200);
    }

    // Get all active (non-delivered) orders for the current driver
    public function getDriverActiveOrders()
    {
        // Get the authenticated driver
        $driver = Auth::user();

        // Fetch all orders where driver_id matches the current driver's ID and status is not 'delivered'
        $orders = Order::where('driver_id', $driver->id)
            ->where('status', '!=', 'delivered')
            ->get();

        return response()->json([
            'message' => 'Active orders retrieved successfully.',
            'orders' => $orders,
        ], 200);
    }


    // Get all delivered orders for the current driver
    public function getDriverDeliveredOrders()
    {
        // Get the authenticated driver
        $driver = Auth::user();

        // Fetch all orders where driver_id matches the current driver's ID and status is 'delivered'
        $orders = Order::where('driver_id', $driver->id)
            ->where('status', 'delivered')
            ->get();

        return response()->json([
            'message' => 'Delivered orders retrieved successfully.',
            'orders' => $orders,
        ], 200);
    }


    // Get a single order by ID (only if it belongs to the current driver)
    public function getDriverOrder($orderId)
    {
        // Get the authenticated driver
        $driver = Auth::user();

        // Find the order or fail
        $order = Order::findOrFail($orderId);

        // Check if the order's driver_id matches the logged-in driver's ID
        if ($order->driver_id !== $driver->id) {
            return response()->json([
                'message' => 'Unauthorized: This order does not belong to you.',
            ], 403);
        }

        return response()->json([
            'message' => 'Order retrieved successfully.',
            'order' => $order,
        ], 200);
    }

}
