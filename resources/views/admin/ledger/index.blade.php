@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-shield"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">SHA-256 Ledger Integrity Verification</h4>
                <div class="page-title-subheading text-muted small">Cryptographic hash-chain audit across all recorded book exchange events.</div>
            </div>
        </div>
    </div>
</div>

<!-- Integrity Status Banner -->
<div class="alert {{ $integrity['intact'] ? 'alert-success' : 'alert-danger' }} d-flex justify-content-between align-items-center mb-4">
    <div>
        <h6 class="fw-bold mb-1">
            {{ $integrity['intact'] ? '✓ Cryptographic Hash Chain Verified Intact' : '⚠ Ledger Tampering Detected at Record #' . ($integrity['broken_id'] ?? '?') }}
        </h6>
        <div class="small">
            {{ $integrity['intact'] ? ($integrity['message'] . ' (' . $integrity['total_records'] . ' total blocks audited)') : $integrity['reason'] }}
        </div>
    </div>
    <a href="{{ route('admin.ledger.index') }}" class="btn btn-sm {{ $integrity['intact'] ? 'btn-success' : 'btn-danger' }}">
        Re-Verify Chain
    </a>
</div>

<div class="main-card card">
    <div class="card-header fw-bold">Immutable Transaction Hash Chain</div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Block #</th>
                    <th>Action</th>
                    <th>Actor</th>
                    <th>Previous Hash</th>
                    <th>Current SHA-256 Hash</th>
                    <th class="text-end pe-4">Recorded</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                <tr class="{{ (!$integrity['intact'] && ($integrity['broken_id'] ?? null) === $rec->id) ? 'table-danger' : '' }}">
                    <td class="ps-4 fw-bold">#{{ $rec->id }}</td>
                    <td><span class="badge bg-dark">{{ $rec->action }}</span></td>
                    <td class="small">{{ $rec->actor->name ?? 'System' }}</td>
                    <td class="font-monospace small text-muted" title="{{ $rec->previous_hash }}">{{ substr($rec->previous_hash, 0, 14) }}...</td>
                    <td class="font-monospace small text-primary" title="{{ $rec->current_hash }}">{{ substr($rec->current_hash, 0, 18) }}...</td>
                    <td class="text-end pe-4 small text-muted">{{ $rec->created_at->format('M d, Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No ledger blocks recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
        <div class="card-footer">{{ $records->links() }}</div>
    @endif
</div>
@endsection