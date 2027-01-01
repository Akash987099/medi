<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserVideo;

class VideoController extends Controller
{
    public function videos(Request $request)
    {
        $user = $request->user();

        $videos = UserVideo::where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['title', 'caption', 'video_type', 'video_path', 'youtube_video_id']);

        return response()->json(['error' => false, 'data' => $videos]);
    }
}
