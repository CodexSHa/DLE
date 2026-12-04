@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-repeat"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Borrow Requests & Transaction Monitor</h4>
                <div class="page-title-subheading text-muted small">Track P2P book loans, GPS handoff distances, PIN verifications, and status overrides.</div>
            </div>
        </div>
    </div>
</div>

<div class="main-card mb-4 card">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title mb-0 fw-bold">All Borrow Transactions</h5>
        <div class="btn-group btn-group-sm">
            @foreach(['all', 'pending', 'approved', 'borrowed', 'returned', 'rejected'] as $st)
                <a href="?status={{ $st }}" class="btn btn-outline-primary {{ $status === $st ? 'active' : '' }}">{{ ucfirst($st) }}</a>
            @endforeach
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Book</th>
                    <th>Borrower → Owner</th>
                    <th class="text-center">GPS Handoff</th>
                    <th class="text-center">Status</th>
                    <th class="text-end pe-4">Admin Override</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                <tr>
                    <td class="ps-4 fw-bold">#{{ $tx->id }}</td>
                    <td>{{ $tx->book->title ?? 'Deleted Book' }}</td>
                    <td class="small">{{ $tx->borrower->name ?? 'N/A' }} → <strong>{{ $tx->owner->name ?? 'N/A' }}</strong></td>
                    <td class="text-center small">
                        @if($tx->handoff_verified_at)
                            <span class="text-success fw-bold">✓ {{ $tx->distance_meters }}m</span>
                        @elseif($tx->verification_code)
                            <span class="text-warning text-dark">PIN Active</span>
                        @else
                            <span class="text-muted">Not Verified</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge bg-{{ $tx->status === 'returned' ? 'success' : ($tx->status === 'borrowed' || $tx->status === 'approved' ? 'primary' : 'secondary') }}">
                            {{ ucfirst($tx->status) }}
                        </span>
                    </td>
                    <td class="text-end pe-4">
                        <form method="POST" action="{{ route('admin.transactions.update-status', $tx) }}" class="d-inline-flex gap-1">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="form-select form-select-sm">
                                @foreach(['pending', 'approved', 'borrowed', 'returned', 'rejected', 'cancelled'] as $opt)
                                    <option value="{{ $opt }}" {{ $tx->status === $opt ? 'selected' : '' }}>{{ ucfirst($opt) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No transactions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transactions->hasPages())
        <div class="card-footer">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection