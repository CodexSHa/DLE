@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-map-marker"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Location & Geofence Management</h4>
                <div class="page-title-subheading text-muted small">Configure verified safe exchange hubs (200m radius) and audit book GPS coordinates.</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Add Safe Pickup Hub -->
    <div class="col-lg-5">
        <div class="main-card card h-100">
            <div class="card-header fw-bold">Add Safe Exchange Hub</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.locations.hubs.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Hub Name</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g., UiTM Jasin Student Center" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Latitude</label>
                            <input type="number" step="any" name="latitude" class="form-control form-control-sm" placeholder="2.221400" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Longitude</label>
                            <input type="number" step="any" name="longitude" class="form-control form-control-sm" placeholder="102.453100" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Geofence Radius (meters)</label>
                        <input type="number" name="radius" value="200" min="20" max="5000" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Safe Hub</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Configured Hubs List -->
    <div class="col-lg-7">
        <div class="main-card card h-100">
            <div class="card-header fw-bold">Configured Safe Exchange Hubs</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Hub Name</th>
                            <th>Coordinates</th>
                            <th>Radius</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($hubs as $idx => $hub)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $hub['name'] }}</td>
                            <td class="small font-monospace">{{ $hub['latitude'] }}, {{ $hub['longitude'] }}</td>
                            <td><span class="badge bg-info text-dark">{{ $hub['radius'] }}m</span></td>
                            <td class="text-end pe-3">
                                <form method="POST" action="{{ route('admin.locations.hubs.destroy', $idx) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">No safe hubs configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Book GPS Coordinate Audit Table -->
<div class="main-card card">
    <div class="card-header fw-bold">Book Pickup GPS Coordinates</div>
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Book Title</th>
                    <th>Location Label</th>
                    <th>Latitude</th>
                    <th>Longitude</th>
                    <th class="text-end pe-4">Update GPS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($books as $book)
                <tr>
                    <td class="ps-4 fw-semibold">{{ $book->title }}</td>
                    <td colspan="4">
                        <form method="POST" action="{{ route('admin.locations.books.update', $book) }}" class="row g-2 align-items-center pe-3">
                            @csrf
                            @method('PATCH')
                            <div class="col-md-4">
                                <input type="text" name="location_name" value="{{ $book->location_name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" step="any" name="latitude" value="{{ $book->latitude }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <input type="number" step="any" name="longitude" value="{{ $book->longitude }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-2 text-end">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                            </div>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection