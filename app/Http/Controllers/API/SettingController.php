<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserWebsiteSetting;

class SettingController extends Controller
{
    public function setting()
    {
        $setting = UserWebsiteSetting::first();

        if ($setting) {
            return response()->json([
                'success' => true,
                'data' => $setting,
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Settings not found.',
            ], 404);
        }
    }
}
