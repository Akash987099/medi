<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\UserEnquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactMessage::create($validated);

        return redirect()
            ->route('home')
            ->with('contact_submitted', true);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['all', ...ContactMessage::STATUSES])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'all';
        $direct = ContactMessage::query()
            ->select('id', 'name', 'email', 'phone', 'subject', 'message', 'status', 'created_at')
            ->selectRaw("'medicare' as source, 'MediCare' as client_name, NULL as source_domain");
        $clients = UserEnquiry::query()->from('user_enquiries as e')
            ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
            ->selectRaw("e.id, e.name, e.email, NULL as phone, e.subject, e.message, e.status, e.created_at,
                'client' as source, u.name as client_name, e.source_domain");
        $messages = ContactMessage::query()->fromSub($direct->unionAll($clients), 'inbox');
        $counts = (clone $messages)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        if ($search !== '') {
            $messages->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%")
                    ->orWhere('source_domain', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $messages->where('status', $status);
        }

        return view('admin.contact-messages.index', [
            'messages' => $messages->latest()->orderBy('source')->orderByDesc('id')->paginate(15)->withQueryString(),
            'filters' => ['q' => $search, 'status' => $status],
            'statuses' => ContactMessage::STATUSES,
            'counts' => $counts,
        ]);
    }

    public function updateStatus(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        return $this->saveStatus($request, $contactMessage);
    }

    public function updateEnquiryStatus(Request $request, UserEnquiry $enquiry): RedirectResponse
    {
        return $this->saveStatus($request, $enquiry);
    }

    private function saveStatus(Request $request, ContactMessage|UserEnquiry $contactMessage): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(ContactMessage::STATUSES)],
        ]);
        $contactMessage->status = $validated['status'];
        $contactMessage->save();

        return redirect()
            ->route('admin.contact-messages.index')
            ->with('status', 'Contact message status updated.');
    }
}
