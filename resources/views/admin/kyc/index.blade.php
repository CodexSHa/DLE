@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-id icon-gradient bg-mean-fruit"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">KYC Identity Verification</h4>
                <div class="page-title-subheading text-muted small">
                    Review and verify pending identity submissions from users.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="main-card mb-4 card">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <h5 class="card-title mb-0 fw-bold">Submitted Verification Records</h5>
        <!-- Filter Tabs -->
        <div class="btn-group btn-group-sm" role="group">
            <a href="?status=all" class="btn btn-outline-secondary {{ request('status', 'all') == 'all' ? 'active' : '' }}">All</a>
            <a href="?status=pending" class="btn btn-outline-warning {{ request('status') == 'pending' ? 'active' : '' }}">Pending</a>
            <a href="?status=approved" class="btn btn-outline-success {{ request('status') == 'approved' ? 'active' : '' }}">Approved</a>
            <a href="?status=declined" class="btn btn-outline-danger {{ request('status') == 'declined' ? 'active' : '' }}">Declined</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="align-middle mb-0 table table-borderless table-striped table-hover">
            <thead>
                <tr>
                    <th class="ps-4">User</th>
                    <th class="text-center">Submitted Date</th>
                    <th class="text-center">Verification Status</th>
                    <th class="text-center">KYCAID Reference</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($verifications as $kyc)
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold text-dark">{{ $kyc->user->name ?? 'N/A' }}</div>
                        <div class="small text-muted">{{ $kyc->user->email ?? '' }}</div>
                    </td>
                    <td class="text-center text-muted">{{ $kyc->created_at->format('M d, Y H:i') }}</td>
                    <td class="text-center">
                       @if($kyc->status === 'pending')
                        <span class="badge bg-warning text-dark px-3 py-2">Pending Review</span>
                        @if(($kyc->user->kyc_status ?? '') === 'kycaid_passed')
                            <div class="small text-success fw-semibold mt-1">✓ KYCAID Passed</div>
                        @elseif(($kyc->user->kyc_status ?? '') === 'kycaid_declined')
                            <div class="small text-danger fw-semibold mt-1">⚠ KYCAID Flagged</div>
                        @else
                            <div class="small text-muted mt-1">Awaiting KYCAID</div>
                        @endif
                        @elseif($kyc->status === 'approved')
                            <span class="badge bg-success px-3 py-2">Approved</span>
                        @elseif($kyc->status === 'declined')
                            <span class="badge bg-danger px-3 py-2">Declined</span>
                        @endif
                    </td>
                    <td class="text-center font-monospace small">{{ $kyc->kycaid_applicant_id ?? 'N/A' }}</td>
                    <td class="text-end pe-4">
                        <button type="button"
                            data-kyc="{{ json_encode($kyc) }}"
                            onclick="openVerifyModal(JSON.parse(this.dataset.kyc))"
                            class="btn btn-primary btn-sm">
                        Review Details
                    </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5 text-muted">No KYC records found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($verifications->hasPages())
    <div class="card-footer d-flex justify-content-center">
        {{ $verifications->links() }}
    </div>
    @endif
</div>

<!-- Bootstrap Modal Dialog -->
<div class="modal fade" id="kycModal" tabindex="-1" aria-labelledby="kycModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalUserName">Review Verification</h5>
                <button type="button" class="btn-close" onclick="closeVerifyModal()" aria-label="Close"></button>
            </div>
            <form id="kycForm" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <!-- KYCAID Automated Pre-Check Banner -->
                <div id="kycaidPrecheckBanner" class="alert alert-warning d-flex align-items-start mb-3 py-2 px-3 small" role="alert">
                    <span id="kycaidPrecheckIcon" class="me-2 fw-bold">⏳</span>
                    <div>
                        <div id="kycaidPrecheckTitle" class="fw-bold">KYCAID Automated Check: Pending</div>
                        <div id="kycaidPrecheckDesc">Waiting for applicant to complete KYCAID verification.</div>
                    </div>
                </div>
                    <!-- Image / PDF Preview Grid -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-secondary small">ID Document (Front/Back)</label>
                            <div class="border rounded p-3 text-center bg-light d-flex align-items-center justify-content-center" style="min-height: 220px;">
                                <!-- Image Preview -->
                                <img id="modalIdImage" src="" alt="ID Document" class="img-fluid rounded d-none" style="max-height: 220px; object-fit: contain;">
                                
                                <!-- PDF Document View Container -->
                                <div id="modalIdPdfContainer" class="d-none text-center">
                                    <i class="pe-7s-news-paper display-4 text-danger mb-2 d-block"></i>
                                    <p class="small text-muted mb-3 fw-bold">PDF Document Uploaded</p>
                                    <a id="modalIdPdfLink" href="" target="_blank" class="btn btn-outline-primary btn-sm px-3">
                                        <i class="pe-7s-look me-1"></i> View PDF Document
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-secondary small">Selfie / Live Verification</label>
                            <div class="border rounded p-3 text-center bg-light d-flex align-items-center justify-content-center" style="min-height: 220px;">
                                <img id="modalSelfieImage" src="" alt="Selfie" class="img-fluid rounded" style="max-height: 220px; object-fit: contain;">
                            </div>
                        </div>
                    </div>

                    <!-- Rejection Reason Block -->
                    <div id="rejectionReasonBlock" class="d-none mb-3">
                        <label for="rejection_reason" class="form-label fw-bold text-danger small">Reason for Rejection</label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="3" class="form-control" placeholder="e.g., Document image is blurry or expired."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeVerifyModal()">Cancel</button>
                    <button type="submit" name="status" value="declined" onclick="enableRejectionReason(event)" class="btn btn-danger">Decline Verification</button>
                    <button type="submit" name="status" value="approved" class="btn btn-success">Approve Verification</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openVerifyModal(kyc) {
    document.getElementById('modalUserName').innerText = 'Review Verification: ' + (kyc.user ? kyc.user.name : '');
    
    const docPath = kyc.id_document_path ? '/storage/' + kyc.id_document_path : '';
    const selfiePath = kyc.selfie_path ? '/storage/' + kyc.selfie_path : '';
    
    const imgEl = document.getElementById('modalIdImage');
    const pdfContainer = document.getElementById('modalIdPdfContainer');
    const pdfLink = document.getElementById('modalIdPdfLink');
    
    const kycState = (kyc.user && kyc.user.kyc_status) ? kyc.user.kyc_status : 'pending';
    const bannerEl = document.getElementById('kycaidPrecheckBanner');
    const iconEl = document.getElementById('kycaidPrecheckIcon');
    const titleEl = document.getElementById('kycaidPrecheckTitle');
    const descEl = document.getElementById('kycaidPrecheckDesc');

    bannerEl.className = 'alert d-flex align-items-start mb-3 py-2 px-3 small';

    if (kycState === 'kycaid_passed' || kyc.status === 'approved') {
        bannerEl.classList.add('alert-success');
        iconEl.innerText = '✓';
        titleEl.innerText = 'KYCAID Automated Check: Passed';
        descEl.innerText = '3D facial liveness and IC document checks succeeded. Ready for Admin final approval.';
    } else if (kycState === 'kycaid_declined' || kyc.status === 'declined') {
        bannerEl.classList.add('alert-danger');
        iconEl.innerText = '⚠';
        titleEl.innerText = 'KYCAID Automated Check: Flagged / Declined';
        descEl.innerText = kyc.rejection_reason || 'KYCAID flagged an issue with the document or liveness check. Inspect photos carefully.';
    } else {
        bannerEl.classList.add('alert-warning');
        iconEl.innerText = '⏳';
        titleEl.innerText = 'KYCAID Automated Check: Awaiting Submission';
        descEl.innerText = 'Applicant session created, or webhook result has not arrived from KYCAID yet.';
    }

    // Check if the uploaded ID document is a PDF
    if (docPath.toLowerCase().endsWith('.pdf')) {
        imgEl.classList.add('d-none');
        pdfContainer.classList.remove('d-none');
        pdfLink.href = docPath;
    } else {
        pdfContainer.classList.add('d-none');
        imgEl.classList.remove('d-none');
        imgEl.src = docPath || 'https://via.placeholder.com/400x250?text=No+ID+Image';
    }

    document.getElementById('modalSelfieImage').src = selfiePath || 'https://via.placeholder.com/400x250?text=No+Selfie+Image';
    document.getElementById('kycForm').action = '/admin/kyc/' + kyc.id + '/status';
    
    var modalEl = document.getElementById('kycModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    } else {
        modalEl.classList.add('show', 'd-block');
        modalEl.style.backgroundColor = 'rgba(0,0,0,0.5)';
    }
}

function closeVerifyModal() {
    var modalEl = document.getElementById('kycModal');
    if (window.bootstrap && window.bootstrap.Modal) {
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }
    modalEl.classList.remove('show', 'd-block');
    modalEl.style.backgroundColor = '';
    document.getElementById('rejectionReasonBlock').classList.add('d-none');
}

function enableRejectionReason(e) {
    const reasonBlock = document.getElementById('rejectionReasonBlock');
    const reasonInput = document.getElementById('rejection_reason');
    if (reasonBlock.classList.contains('d-none')) {
        e.preventDefault();
        reasonBlock.classList.remove('d-none');
        reasonInput.focus();
    }
}
</script>
@endsection