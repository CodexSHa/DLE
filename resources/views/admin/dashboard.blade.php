@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-rocket"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">DLE Admin Command Center</h4>
                <div class="page-title-subheading text-muted small">
                    Real-time overview of e-KYC verifications, book circulation, geofence security, and SHA-256 ledger integrity.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card main-card p-3 border-start border-primary border-4">
            <div class="small text-muted fw-bold text-uppercase">Members (Verified)</div>
            <div class="fs-3 fw-bold text-dark mt-1">{{ $stats['total_users'] }} <span class="fs-6 text-success">({{ $stats['verified_users'] }} KYC)</span></div>
            <a href="{{ route('admin.kyc.index') }}" class="small text-decoration-none mt-1">Pending KYCs: <strong>{{ $stats['pending_kycs'] }}</strong> →</a>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card main-card p-3 border-start border-success border-4">
            <div class="small text-muted fw-bold text-uppercase">Books & Active Loans</div>
            <div class="fs-3 fw-bold text-dark mt-1">{{ $stats['total_books'] }} <span class="fs-6 text-primary">({{ $stats['active_loans'] }} Active)</span></div>
            <a href="{{ route('admin.books.index') }}" class="small text-decoration-none mt-1">Manage Catalogue →</a>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card main-card p-3 border-start {{ $ledgerStatus['intact'] ? 'border-info' : 'border-danger' }} border-4">
            <div class="small text-muted fw-bold text-uppercase">SHA-256 Audit Ledger</div>
            <div class="fs-5 fw-bold {{ $ledgerStatus['intact'] ? 'text-success' : 'text-danger' }} mt-2">
                {{ $ledgerStatus['intact'] ? '✓ Chain Intact' : '⚠ Tampering Detected' }}
            </div>
            <a href="{{ route('admin.ledger.index') }}" class="small text-decoration-none mt-1">{{ $stats['ledger_count'] }} Blocks Logged →</a>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card main-card p-3 border-start {{ $alertCount > 0 ? 'border-warning' : 'border-secondary' }} border-4">
            <div class="small text-muted fw-bold text-uppercase">Security & Alerts</div>
            <div class="fs-3 fw-bold text-dark mt-1">{{ $alertCount }} <span class="fs-6 text-muted">Flagged</span></div>
            <a href="{{ route('admin.security.index') }}" class="small text-decoration-none mt-1">Inspect Alerts →</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent KYC Submissions -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">Recent KYC Submissions</h6>
                <a href="{{ route('admin.kyc.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th class="ps-3">Member</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentKycs as $kyc)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $kyc->user->name ?? 'N/A' }}</td>
                            <td>
                                <span class="badge bg-{{ $kyc->status === 'approved' ? 'success' : ($kyc->status === 'declined' ? 'danger' : 'warning text-dark') }}">
                                    {{ ucfirst($kyc->status) }}
                                </span>
                            </td>
                            <td class="text-end pe-3 small text-muted">{{ $kyc->created_at->diffForHumans() }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No KYC records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Borrow Transactions -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold">Recent Borrow Requests</h6>
                <a href="{{ route('admin.transactions.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th class="ps-3">Book</th>
                            <th>Borrower</th>
                            <th class="text-end pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $tx)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $tx->book->title ?? 'Deleted Book' }}</td>
                            <td class="small">{{ $tx->borrower->name ?? 'N/A' }}</td>
                            <td class="text-end pe-3">
                                <span class="badge bg-secondary">{{ ucfirst($tx->status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No borrow transactions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection