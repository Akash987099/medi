<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\UserSocialMediaLink;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function socials()
    {
        $socials = UserSocialMediaLink::where('is_active', true)->get();

        return response()->json([
            'success' => true,
            'data' => $socials,
        ]);
    }
}
