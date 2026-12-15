@extends('dashboard.layout.root')
@section('content')
<div class="container-fluid py-3"><h3>My attendance notifications</h3>
@forelse($notices as $notice)
<div class="card my-3"><div class="card-body">
    <h5>{{ $notice->title }} @unless($notice->read_at)<span class="badge badge-primary">New</span>@endunless</h5>
    <p style="white-space:pre-wrap">{{ $notice->body }}</p>
    <small>{{ $notice->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</small>
    @unless($notice->read_at)<form method="POST" action="{{ route('attendance-reminders.read', $notice) }}">@csrf<button class="btn btn-sm btn-outline-primary mt-2">Mark read</button></form>@endunless
</div></div>
@empty<p>No attendance reminders yet.</p>@endforelse
{{ $notices->links() }}
</div>
@endsection
