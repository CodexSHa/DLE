@extends('layouts.admin')

@section('content')
<div class="app-page-title mb-4">
    <div class="page-title-wrapper">
        <div class="page-title-heading">
            <div class="page-title-icon bg-primary text-white p-3 rounded-circle me-3">
                <i class="pe-7s-notebook"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Book Directory Management</h4>
                <div class="page-title-subheading text-muted small">Monitor listed books, availability states, pickup locations, and peer ratings.</div>
            </div>
        </div>
    </div>
</div>

<div class="main-card mb-4 card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <form method="GET" action="{{ route('admin.books.index') }}" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search title, author, ISBN...">
            <select name="status" class="form-select form-select-sm">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="available" {{ $status === 'available' ? 'selected' : '' }}>Available</option>
                <option value="borrowed" {{ $status === 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                <option value="unavailable" {{ $status === 'unavailable' ? 'selected' : '' }}>Unavailable</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Book & ISBN</th>
                    <th>Owner</th>
                    <th>Pickup Location</th>
                    <th class="text-center">Rating</th>
                    <th class="text-center">Status</th>
                    <th class="text-end pe-4">Moderation</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold">{{ $book->title }}</div>
                        <div class="small text-muted">{{ $book->author }} {{ $book->isbn ? '• ISBN: '.$book->isbn : '' }}</div>
                    </td>
                    <td>{{ $book->owner->name ?? 'N/A' }}</td>
                    <td class="small">{{ $book->location_name ?? 'Not Set' }}</td>
                    <td class="text-center">
                        {{ $book->reviews_avg_rating ? number_format($book->reviews_avg_rating, 1) . ' ★' : '—' }}
                    </td>
                    <td class="text-center">
                        <span class="badge bg-{{ $book->status === 'available' ? 'success' : ($book->status === 'borrowed' ? 'warning text-dark' : 'secondary') }}">
                            {{ ucfirst($book->status) }}
                        </span>
                    </td>
                    <td class="text-end pe-4">
                        <form method="POST" action="{{ route('admin.books.update-status', $book) }}" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $book->status === 'unavailable' ? 'available' : 'unavailable' }}">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                {{ $book->status === 'unavailable' ? 'Enable' : 'Unlist' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.books.destroy', $book) }}" class="d-inline" onsubmit="return confirm('Delete this book permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">No books found matching filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($books->hasPages())
        <div class="card-footer">{{ $books->links() }}</div>
    @endif
</div>
@endsection