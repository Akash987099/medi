<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserReview;

class ReviewController extends Controller
{
    public function reviews(Request $request)
    {
        $user = $request->user();

        $reviews = UserReview::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['error' => false, 'data' => $reviews]);
    }
}
