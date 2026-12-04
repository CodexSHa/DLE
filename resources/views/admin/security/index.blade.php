@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-danger text-white p-3 rounded-circle me-3">
                <i class="pe-7s-attention"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Security & Risk Monitoring Alerts</h4>
                <div class="page-title-subheading text-muted small">Real-time anomaly detection for geofence breaches, expired PINs, flagged KYCs, and low-trust accounts.</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Low Trust Score Watchlist -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header fw-bold text-danger">Low Trust Score Watchlist (&lt; 50.00)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Member</th>
                            <th>Score</th>
                            <th class="text-end pe-3">Adjust Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowTrustUsers as $u)
                        <tr>
                            <td class="ps-3">{{ $u->name }} <div class="small text-muted">{{ $u->email }}</div></td>
                            <td><span class="badge bg-danger">{{ number_format($u->trust_score, 2) }}</span></td>
                            <td class="text-end pe-3">
                                <form method="POST" action="{{ route('admin.security.adjust-trust', $u) }}" class="d-inline-flex gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" step="0.5" min="0" max="100" name="trust_score" value="{{ $u->trust_score }}" class="form-control form-control-sm" style="width: 80px;">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Set</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No users below 50.00 trust score.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Flagged / Declined KYCs -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header fw-bold text-warning text-dark">Flagged / Declined e-KYC Submissions</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Member</th>
                            <th>Reason</th>
                            <th class="text-end pe-3">Inspect</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($flaggedKycs as $fk)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $fk->user->name ?? 'N/A' }}</td>
                            <td class="small text-danger">{{ $fk->rejection_reason ?? 'Flagged by KYCAID' }}</td>
                            <td class="text-end pe-3"><a href="{{ route('admin.kyc.index') }}" class="btn btn-sm btn-outline-secondary">Review</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No flagged KYC alerts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Out-of-Bounds Geofence Handoffs -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header fw-bold">Geofence Radius Anomalies (&gt; 200m)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Request</th>
                            <th>Borrower</th>
                            <th class="text-end pe-3">Distance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($geofenceViolations as $gv)
                        <tr>
                            <td class="ps-3">#{{ $gv->id }} — {{ $gv->book->title ?? 'Book' }}</td>
                            <td class="small">{{ $gv->borrower->name ?? 'N/A' }}</td>
                            <td class="text-end pe-3"><span class="badge bg-danger">{{ $gv->distance_meters }}m</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No out-of-bounds handoffs detected.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Expired Handoff PINs -->
    <div class="col-lg-6">
        <div class="main-card card">
            <div class="card-header fw-bold">Expired Unverified Handoff PINs</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Request</th>
                            <th>Borrower</th>
                            <th class="text-end pe-3">Expired</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expiredPins as $ep)
                        <tr>
                            <td class="ps-3">#{{ $ep->id }} — {{ $ep->book->title ?? 'Book' }}</td>
                            <td class="small">{{ $ep->borrower->name ?? 'N/A' }}</td>
                            <td class="text-end pe-3 small text-muted">{{ $ep->verification_expires_at->diffForHumans() }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">No expired PIN alerts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection