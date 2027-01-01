<?php

namespace App\Http\Controllers;

use App\Models\UserEnquiry;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public function adminIndex(Request $request)
    {
        return $this->inbox($request, true);
    }

    public function userIndex(Request $request)
    {
        return $this->inbox($request, false);
    }

    private function inbox(Request $request, bool $isAdmin)
    {
        $user = $isAdmin ? null : $request->user('user');
        $query = $isAdmin ? UserEnquiry::with('user:id,name,role') : $user->enquiries();
        $search = trim($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '');

        if ($search !== '') {
            $query->where(function ($match) use ($search, $isAdmin) {
                $term = "%{$search}%";
                $match->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('message', 'like', $term);

                if ($isAdmin) {
                    $match->orWhere('source_domain', 'like', $term)
                        ->orWhereHas('user', fn ($owner) => $owner->where('name', 'like', $term));
                }
            });
        }

        $enquiries = $query->latest('id')->paginate(15)->withQueryString();

        return response()->view('enquiries.index', compact('user', 'isAdmin', 'search', 'enquiries'))
            ->header('Cache-Control', 'private, no-store');
    }
}
