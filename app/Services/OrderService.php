<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStoreProduct;
use App\Models\StoreProduct;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use Square\Models\CreatePaymentRequest;
use Square\Models\Money;
use Square\SquareClient;

class OrderService
{
    public function checkout(array $data)
    {
        try {
            DB::beginTransaction();

            // Process cart items
            [$orderItems, $totalPrice] = $this->processCart($data['cart']);

            // Handle payment
            $paymentId = $this->handlePayment($data['payment_method'], $data['payment_nonce'] ?? null, $totalPrice);

            // Create and populate the order
            $order = $this->createOrder($data['location_id'], $totalPrice);
            $this->attachOrderItems($order, $orderItems);
            $this->assignDriverToOrder($order);
            DB::commit();

            return response()->json([
                'message' => 'Order placed successfully.',
                'order_id' => $order->id,
                'products' => $order->products,
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Checkout failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function processCart(array $cartItems): array
    {
        $orderItems = [];
        $totalPrice = 0;

        foreach ($cartItems as $item) {
            $storeProduct = StoreProduct::find($item['store_product_id']);

            if (!$storeProduct) {
                throw new Exception("StoreProduct not found for ID {$item['store_product_id']}");
            }

            if ($storeProduct->stock < $item['quantity']) {
                throw new Exception("Insufficient stock for StoreProduct ID {$item['store_product_id']}");
            }

            $totalPrice += $storeProduct->price * $item['quantity'];
            $orderItems[] = [
                'store_product_id' => $storeProduct->id,
                'quantity' => $item['quantity'],
            ];
        }

        return [$orderItems, $totalPrice];
    }

    private function handlePayment(string $method, ?string $nonce, int $amount): ?string
    {
        if ($method === 'cash_on_delivery') {
            return null; // No payment required for COD
        }

        $paymentResult = $this->processPayment($method, $nonce, $amount);

        if (!$paymentResult['success']) {
            throw new Exception($paymentResult['message']);
        }

        return $paymentResult['payment_id'];
    }

    private function processPayment(string $method, ?string $nonce, int $amount): array
    {
        if ($method !== 'credit_card') {
            return [
                'success' => false,
                'message' => 'Unsupported payment method',
            ];
        }

        try {
            $squareClient = new SquareClient([
                'accessToken' => config('services.square.access_token'),
                'environment' => config('services.square.environment'),
            ]);

            $idempotencyKey = Uuid::uuid4()->toString();

            $amountMoney = new Money();
            $amountMoney->setAmount($amount);
            $amountMoney->setCurrency('GBP');

            $paymentRequest = new CreatePaymentRequest($nonce, $idempotencyKey);
            $paymentRequest->setAmountMoney($amountMoney);

            $response = $squareClient->getPaymentsApi()->createPayment($paymentRequest);

            if ($response->isSuccess()) {
                return [
                    'success' => true,
                    'payment_id' => $response->getResult()->getPayment()->getId(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Payment failed: ' . json_encode($response->getErrors()),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function createOrder($locationId, $totalPrice): Order
    {
        return Order::create([
            'user_id' => auth()->id(),
            'location_id' => $locationId,
            'status' => 'pending',
            'total_price' => $totalPrice,
        ]);
    }

    private function attachOrderItems(Order $order, array $orderItems): void
    {
        foreach ($orderItems as $orderItem) {
            OrderStoreProduct::create([
                'order_id' => $order->id,
                'store_product_id' => $orderItem['store_product_id'],
                'quantity' => $orderItem['quantity'],
            ]);

            // Decrement stock
            StoreProduct::find($orderItem['store_product_id'])->decrement('stock', $orderItem['quantity']);
        }
    }

    private function assignDriverToOrder(Order $order)
    {

        // Find the first available driver (user with "driver" role and is_available = true)
        $driver = User::where('role', 'driver')
            ->where('is_available', true)
            ->first();

        if (!$driver) {
            throw new Exception("No available drivers at the moment.");
        }

        // Assign the driver to the order
        $order->driver_id = $driver->id;
        $order->status = 'assigned_a_driver'; // Update status to 'assigned' or a suitable value
        $order->save();

        // Optionally, update the driver's availability
        $driver->is_available = false;  // Driver is now assigned, so set as unavailable
        $driver->save();
    }
}
