@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-paper-plane"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Telegram Bot Configuration & Broadcast</h4>
                <div class="page-title-subheading text-muted small">Manage Telegram Bot API credentials, verify connectivity, and send system notifications.</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Bot Connection & Token Form -->
    <div class="col-lg-6">
        <div class="main-card card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold">Bot API Configuration</span>
                @if($botInfo)
                    <span class="badge bg-success">● Connected ({{ '@' . $botInfo['username'] }})</span>
                @else
                    <span class="badge bg-danger">● Disconnected</span>
                @endif
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">Active Token: <code>{{ $maskedToken }}</code></p>
                <form method="POST" action="{{ route('admin.telegram.config.update') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Update TELEGRAM_BOT_TOKEN</label>
                        <input type="text" name="bot_token" class="form-control form-control-sm" placeholder="123456789:ABCdefGHIjklMNOpqrSTUvwxYZ" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Save Token to .env</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Test Ping & Broadcast -->
    <div class="col-lg-6">
        <div class="main-card card h-100">
            <div class="card-header fw-bold">Test Delivery & Broadcast</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.telegram.test') }}" class="mb-3 pb-3 border-bottom">
                    @csrf
                    <label class="form-label small fw-bold">Send Test Ping to Chat ID</label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="chat_id" class="form-control" placeholder="e.g., 1048291034" required>
                        <button type="submit" class="btn btn-outline-primary">Send Test Ping</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('admin.telegram.broadcast') }}">
                    @csrf
                    <label class="form-label small fw-bold">Broadcast System Alert to All Linked Members ({{ $linkedUsers->count() }})</label>
                    <textarea name="broadcast_message" rows="2" class="form-control form-control-sm mb-2" placeholder="Announcement message..." required></textarea>
                    <button type="submit" class="btn btn-success btn-sm">Broadcast to All Linked Users</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Linked Members Table -->
<div class="main-card card">
    <div class="card-header fw-bold">Members with Linked Telegram Chat IDs ({{ $linkedUsers->count() }})</div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Member</th>
                    <th>Email</th>
                    <th>Telegram Chat ID</th>
                    <th class="text-end pe-4">Quick Ping</th>
                </tr>
            </thead>
            <tbody>
                @forelse($linkedUsers as $lu)
                <tr>
                    <td class="ps-4 fw-semibold">{{ $lu->name }}</td>
                    <td class="small">{{ $lu->email }}</td>
                    <td class="font-monospace small">{{ $lu->telegram_chat_id }}</td>
                    <td class="text-end pe-4">
                        <form method="POST" action="{{ route('admin.telegram.test') }}">
                            @csrf
                            <input type="hidden" name="chat_id" value="{{ $lu->telegram_chat_id }}">
                            <button type="submit" class="btn btn-sm btn-outline-primary">Ping User</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">No users have linked a Telegram Chat ID yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection