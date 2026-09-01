<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\NotificationService;

class AccountController extends Controller
{
    public function index()
    {
        return Account::all();
    }

    public function show($id)
    {
        $account = Account::find($id);

        if (!$account) {
            return response()->json(['message' => 'Account not found'], 404);
        }

        return $account;
    }

    public function signup(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:accounts,email',
            'password' => 'required|string|min:6',
            'role' => 'nullable|string|in:admin,customer',
        ]);

        $account = Account::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'] ?? 'customer',
        ]);

        NotificationService::send([
            'customer_email' => $account->email,
            'title' => 'Welcome to ShopModern!',
            'message' => "Hi {$account->name}, welcome to ShopModern! Your account has been successfully created.",
            'category' => 'account',
            'type' => 'success',
            'audience' => 'customer',
            'related_id' => $account->id,
            'related_type' => 'account',
            'action_url' => '/profile',
        ]);

        NotificationService::send([
            'title' => 'New User Registration',
            'message' => "A new user has registered: {$account->name}",
            'category' => 'admin',
            'type' => 'info',
            'audience' => 'admin',
            'related_id' => $account->id,
            'related_type' => 'account',
            'action_url' => '/admin/users',
        ]);

        return response()->json($account, 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $account = Account::where('email', $validated['email'])->first();

        if (!$account || !Hash::check($validated['password'], $account->password)) {
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        $token = $account->createToken('auth_token')->plainTextToken;

        return response()->json([
            'account' => $account,
            'token' => $token,
        ]);
    }

    public function update(Request $request, $id)
    {
        $account = Account::find($id);

        if (!$account) {
            return response()->json(['message' => 'Account not found'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string',
            'email' => 'sometimes|required|email|unique:accounts,email,' . $id,
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'zip_code' => 'nullable|string',
        ]);

        $account->update($validated);

        return $account;
    }

    public function destroy($id)
    {
        $account = Account::find($id);

        if (!$account) {
            return response()->json(['message' => 'Account not found'], 404);
        }

        $account->delete();

        return response()->json(['message' => 'Account deleted']);
    }

    public function getCustomerStats()
    {
        $accounts = Account::where('role', 'customer')
            ->whereNotNull('role')
            ->get();
        
        $customers = $accounts->map(function ($account) {
            $orders = \App\Models\Order::where('customer_email', $account->email)->get();
            
            return [
                'id' => $account->id,
                'name' => $account->name,
                'email' => $account->email,
                'avatar' => $account->avatar,
                'address' => $account->address,
                'city' => $account->city,
                'zip_code' => $account->zip_code,
                'order_count' => $orders->count(),
                'total_value' => $orders->sum('total_amount'),
                'last_order_date' => $orders->max('created_at'),
                'created_at' => $account->created_at,
            ];
        });

        return response()->json($customers);
    }

    public function getCustomerDetail($id)
    {
        $account = Account::where('id', $id)
            ->where('role', 'customer')
            ->first();

        if (!$account) {
            return response()->json(['message' => 'Customer not found'], 404);
        }

        $orders = \App\Models\Order::where('customer_email', $account->email)
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get();

        $customerData = [
            'id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'avatar' => $account->avatar,
            'address' => $account->address,
            'city' => $account->city,
            'zip_code' => $account->zip_code,
            'role' => $account->role,
            'order_count' => $orders->count(),
            'total_value' => $orders->sum('total_amount'),
            'last_order_date' => $orders->max('created_at'),
            'created_at' => $account->created_at,
            'orders' => $orders,
        ];

        return response()->json($customerData);
    }
}