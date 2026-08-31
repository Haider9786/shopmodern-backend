<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use App\Services\NotificationService;

class ReviewController extends Controller
{
    public function index()
    {
        return Review::orderBy('created_at', 'desc')->get();
    }

    public function show($id)
    {
        $review = Review::find($id);

        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        return $review;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'customer_name' => 'required|string',
            'customer_email' => 'required|email',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string',
        ]);

        $review = Review::create($validated);

        NotificationService::send([
            'customer_email' => $review->customer_email,
            'title' => 'Review Submitted',
            'message' => "Your {$review->rating}-star review has been submitted and is pending approval.",
            'category' => 'reviews',
            'type' => 'info',
            'audience' => 'customer',
            'related_id' => $review->id,
            'related_type' => 'review',
            'action_url' => '/profile',
        ]);

        NotificationService::send([
            'title' => 'New Review Submitted',
            'message' => "A new {$review->rating}-star review has been submitted for approval",
            'category' => 'admin',
            'type' => 'info',
            'audience' => 'admin',
            'related_id' => $review->id,
            'related_type' => 'review',
            'action_url' => '/admin/reviews',
        ]);

        return response()->json($review, 201);
    }

    public function update(Request $request, $id)
    {
        $review = Review::find($id);

        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $previousStatus = $review->status;

        $review->update($request->only(['status', 'rating', 'comment']));

        if ($previousStatus !== $review->status && $review->status !== 'pending' && $review->customer_email) {
            $statusLabel = ucfirst($review->status);

            NotificationService::send([
                'customer_email' => $review->customer_email,
                'title' => "Review {$statusLabel}",
                'message' => "Your {$review->rating}-star review has been {$review->status}",
                'category' => 'reviews',
                'type' => $review->status === 'approved' ? 'success' : 'warning',
                'audience' => 'customer',
                'related_id' => $review->id,
                'related_type' => 'review',
                'action_url' => '/profile',
            ]);
        }

        return $review;
    }

    public function destroy($id)
    {
        $review = Review::find($id);

        if (!$review) {
            return response()->json(['message' => 'Review not found'], 404);
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted']);
    }
}