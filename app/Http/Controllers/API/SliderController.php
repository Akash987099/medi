<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserSliderItem;

class SliderController extends Controller
{
    public function sliders(Request $request)
    {
        $user = $request->user();

        $sliders = UserSliderItem::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['title', 'caption', 'image_path']);

        return response()->json(['error' => false, 'data' => $sliders]);
    }
}
