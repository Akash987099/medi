@extends($isAdmin ? 'layout.app' : 'users.layout.app')
@section('title', 'Website Enquiries')
@section('content')
<style>
  .enquiry-inbox { font-size:13px; line-height:1.6; overflow-wrap:anywhere }
  .enquiry-inbox .panel-heading, .enquiry-search { display:flex; align-items:center; flex-wrap:wrap; gap:10px }
  .enquiry-search { flex:1 1 300px; max-width:520px }
  .enquiry-search input, .enquiry-search button { padding:10px 12px; border:1px solid var(--line); border-radius:8px; font:inherit }
  .enquiry-search input { flex:1; min-width:130px }
  .enquiry-search button { background:var(--green-dark); color:white; cursor:pointer }
  .enquiry-inbox a { color:var(--green-dark); text-decoration:underline; text-underline-offset:3px }
  .enquiry-inbox details { border-top:1px solid var(--line) }
  .enquiry-inbox summary { cursor:pointer; display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.6fr) auto 16px; gap:16px; align-items:center; padding:16px 20px; list-style:none }
  .enquiry-inbox summary::-webkit-details-marker { display:none }
  .enquiry-inbox summary:hover, .enquiry-inbox details[open] summary { background:var(--sage) }
  .enquiry-inbox details[open] i { transform:rotate(180deg) }
  .enquiry-inbox small, .enquiry-inbox time { display:block; color:var(--green-dark); font-size:12px }
  .enquiry-inbox .message-copy { padding:18px 20px; font-size:14px }
  .enquiry-inbox .message-copy p { white-space:pre-wrap; margin-bottom:14px }
  .enquiry-empty { padding:40px 16px; text-align:center; border-top:1px solid var(--line) }
  @media(max-width:720px) {
    .enquiry-inbox summary { grid-template-columns:1fr 16px; gap:6px; padding:14px }
    .enquiry-inbox summary > i { grid-area:1/2 }
    .enquiry-inbox summary > span, .enquiry-inbox time { grid-column:1 }
  }
</style>
<main class="main-panel">
  <header class="topbar">
    <div class="topbar-left">
      <button class="icon-button mobile-menu" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="main-navigation"><i class="fas fa-bars"></i></button>
      <div class="breadcrumb"><strong>Workspace</strong><span> / </span>Website Enquiries</div>
    </div>
  </header>
  <div class="content-scroll">
    <div class="content-wrap enquiry-inbox">
      <section class="page-heading">
        <div>
          <p class="eyebrow">{{ $isAdmin ? 'All hospitals and doctors' : $user->name }}</p>
          <h1>Website Enquiries</h1>
          <p class="page-subtitle">Select an enquiry to read the full message and reply by email.</p>
        </div>
      </section>
      <section class="panel" aria-label="Website enquiries">
        <div class="panel-heading">
          <h2 class="panel-title">Inbox ({{ $enquiries->total() }})</h2>
          <form class="enquiry-search" method="get" action="{{ url()->current() }}">
            <input type="search" name="q" aria-label="Search enquiries" maxlength="120" value="{{ $search }}" placeholder="{{ $isAdmin ? 'Sender, subject, message or account' : 'Name, email, subject or message' }}">
            <button type="submit">Search</button>
            @if($search !== '') <a href="{{ url()->current() }}">Clear</a> @endif
          </form>
        </div>
        @error('q') <p role="alert">{{ $message }}</p> @enderror
        @forelse($enquiries as $entry)
          <details>
            <summary>
              <span><strong>{{ $entry->name }}</strong><small>{{ $entry->email }}</small></span>
              <span>
                <strong>{{ $entry->subject ?: 'General enquiry' }}</strong>
                @if($isAdmin)
                  <small>To {{ $entry->user?->name ?? 'Unavailable account' }}</small>
                  <small>{{ $entry->source_domain ?? 'Domain not recorded' }}</small>
                @endif
              </span>
              <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->format('d M Y, h:i A T') }}</time>
              <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </summary>
            <div class="message-copy">
              <p>{{ $entry->message }}</p>
              @if($entry->email)
                <a href="mailto:{{ $entry->email }}?subject={{ rawurlencode('Re: '.str_replace(["\r", "\n"], ' ', $entry->subject ?? '')) }}">Reply to {{ $entry->email }}</a>
              @endif
            </div>
          </details>
        @empty
          <p class="enquiry-empty">{{ $search !== '' ? 'No enquiries match your search.' : 'No website enquiries yet.' }}</p>
        @endforelse
        @if($enquiries->hasPages())
          <div class="category-pagination">{{ $enquiries->links('vendor.pagination.compact') }}</div>
        @endif
      </section>
    </div>
  </div>
</main>
@endsection
