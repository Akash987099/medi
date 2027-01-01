<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;

class ContactController extends Controller
{
    public function store(StoreEnquiryRequest $request)
    {
        $request->user()->enquiries()->create($request->validated());

        return response()->json([
            'error' => false,
            'message' => 'Your message has been sent successfully.',
        ], 201);
    }
}
