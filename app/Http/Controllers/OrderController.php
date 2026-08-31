<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\NotificationService;

class OrderController extends Controller
{
    public function index()
    {
        return Order::with('items')->orderBy('created_at', 'desc')->get();
    }

    public function show($id)
    {
        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        return $order;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_email' => 'required|email',
            'customer_name' => 'required|string',
            'total_amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'carrier' => 'nullable|string',
            'shipping_address' => 'nullable|array',
            'shipping_address.address' => 'nullable|string',
            'shipping_address.city' => 'nullable|string',
            'shipping_address.zip_code' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.name' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.image' => 'nullable|string',
        ]);

        $order = DB::transaction(function () use ($validated) {
            $order = Order::create([
                'customer_email' => $validated['customer_email'],
                'customer_name' => $validated['customer_name'],
                'total_amount' => $validated['total_amount'],
                'payment_method' => $validated['payment_method'] ?? 'Credit Card',
                'carrier' => $validated['carrier'] ?? 'FedEx',
                'shipping_address' => $validated['shipping_address']['address'] ?? null,
                'shipping_city' => $validated['shipping_address']['city'] ?? null,
                'shipping_zip_code' => $validated['shipping_address']['zip_code'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $order->items()->create($item);
            }

            return $order;
        });

        NotificationService::send([
            'customer_email' => $order->customer_email,
            'title' => 'Order Placed Successfully!',
            'message' => "Your order #{$order->id} for \${$order->total_amount} has been placed successfully.",
            'category' => 'order',
            'type' => 'success',
            'audience' => 'customer',
            'related_id' => $order->id,
            'related_type' => 'order',
            'action_url' => '/profile',
        ]);

        NotificationService::send([
            'title' => 'New Order Received',
            'message' => "Order #{$order->id} placed by {$order->customer_name} for \${$order->total_amount}",
            'category' => 'admin',
            'type' => 'success',
            'audience' => 'admin',
            'related_id' => $order->id,
            'related_type' => 'order',
            'action_url' => '/admin/orders',
        ]);

        return response()->json($order->load('items'), 201);
    }

    public function update(Request $request, $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $previousStatus = $order->status;

        $order->update($request->only([
            'status',
            'payment_method',
            'carrier',
            'shipping_address',
            'shipping_city',
            'shipping_zip_code',
        ]));

        if ($previousStatus !== $order->status && $order->customer_email) {
            $statusLabel = ucfirst($order->status);

            NotificationService::send([
                'customer_email' => $order->customer_email,
                'title' => "Order {$statusLabel}",
                'message' => "Your order #{$order->id} has been marked as {$order->status}",
                'category' => 'order',
                'type' => 'info',
                'audience' => 'customer',
                'related_id' => $order->id,
                'related_type' => 'order',
                'action_url' => '/profile',
            ]);
        }

        return $order;
    }

    public function destroy($id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $order->delete();

        return response()->json(['message' => 'Order deleted']);
    }
}