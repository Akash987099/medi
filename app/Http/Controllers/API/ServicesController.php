<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Models\UserService;

class ServicesController extends Controller
{
    public function services(Request $request)
    {
        $services = $request->user()->services;

        if (!$services) {
            return response()->json([
                'error' => true,
                'message' => 'Services not found.',
            ], 404);
        }

        return response()->json([
            'error' => false,
            'data' => $services,
        ]);
    }

    public function serviceDetails(Request $request, $id)
    {
        $service = $request->user()->services()->find($id);

        if (!$service) {
            return response()->json([
                'error' => true,
                'message' => 'Service not found.',
            ], 404);
        }

        return response()->json([
            'error' => false,
            'data' => $service,
        ]);
    }
}
