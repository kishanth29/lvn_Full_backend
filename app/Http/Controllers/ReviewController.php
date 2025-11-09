<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index()
    {
        $user = Auth::user();
        return $user->role === 'admin' ? Review::all() : Review::where('user_id', $user->id)->get();
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $review = Review::create(array_merge($request->all(), ['user_id' => $user->id]));
        return response()->json($review, 201);
    }

    public function show(Review $review)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $review->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        return $review;
    }

    public function update(Request $request, Review $review)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $review->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $review->update($request->all());
        return response()->json($review);
    }

    public function destroy(Review $review)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $review->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $review->delete();
        return response()->json(null, 204);
    }
}
