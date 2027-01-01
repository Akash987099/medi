<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Models\UserAboutUsPage;

class AboutController extends Controller
{
    public function AboutUs(Request $request)
    {
        $aboutUsPage = $request->user()->aboutUsPage;

        if (!$aboutUsPage) {
            return response()->json([
                'error' => true,
                'message' => 'About Us page not found.',
            ], 404);
        }

        return response()->json([
            'error' => false,
            'data' => [
                'hero_title' => $aboutUsPage->hero_title,
                'intro' => $aboutUsPage->intro,
                'hero_image_url' => $aboutUsPage->hero_image_url,
                'sections' => $aboutUsPage->sections,
            ],
        ]);
    }
}
