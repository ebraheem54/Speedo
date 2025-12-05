<?php

namespace App\Http\Controllers;

use App\Http\Requests\Orders\CheckoutRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }


    public function getOrders()
    {
        $orders = Auth::user()->orders;
        return response()->json($orders);
    }


    public function show(Order $order)
    {
        if ($order->user_id != Auth::id()) return response()->json(['message' => 'Unauthorized', 403]);

        $order->load('products.storeProduct.product');

        // Format the response
        $formattedProducts = $order->products->map(function ($product) {
            return [
                'id' => $product->storeProduct->product->id,
                'name' => $product->storeProduct->product->name,
                'description' => $product->storeProduct->product->description,
                'barcode' => $product->storeProduct->product->barcode,
                'category_id' => $product->storeProduct->product->category_id,
                'photos_url' => $product->storeProduct->product->photos_url,
                'price' => $product->storeProduct->price,

            ];
        });

        return response()->json([
            'order' => [
                'id' => $order->id,
                'location_id' => $order->location_id,
                'user_id' => $order->user_id,
                'driver_id' => $order->driver_id,
                'status' => $order->status,
                'total_price' => $order->total_price,
                'created_at' => $order->created_at,
                'updated_at' => $order->updated_at,
            ],
            'products' => $formattedProducts,
        ]);
    }


    public function checkout(CheckoutRequest $request)
    {
        return response()->json($this->orderService->checkout($request->validated()), 201);
    }


    public function cancelOrder(Request $request, Order $order)
    {
        // Get the authenticated user
        $user = Auth::user();

        // Check if the order belongs to the authenticated user
        if ($order->user_id !== $user->id) {
            return response()->json([
                'message' => 'Unauthorized: This order does not belong to you.',
            ], 403);
        }

        // Check if the order status is 'pending'
        if ($order->status === 'pending' || $order->status === 'assigned a driver') {
            // Update the order status to 'cancelled'
            $order->status = 'cancelled';
            $order->save();

            // Return a success response
            return response()->json([
                'message' => 'Order has been cancelled successfully.',
                'order' => $order
            ], 200);
        }

        // If the order status is not 'pending', return an error response
        return response()->json([
            'message' => 'Order cannot be cancelled',
            'order' => $order
        ], 400);
    }
}
