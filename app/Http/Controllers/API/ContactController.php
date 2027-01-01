<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;

class ContactController extends Controller
{
    public function store(StoreEnquiryRequest $request)
    {
        $enquiry = $request->user()->enquiries()->make($request->validated());
        $enquiry->source_domain = $request->attributes->get('verified_domain');
        $enquiry->save();

        return response()->json([
            'error' => false,
            'message' => 'Your message has been sent successfully.',
        ], 201);
    }
}
