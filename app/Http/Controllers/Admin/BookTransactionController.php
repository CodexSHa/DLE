<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookRequest;
use App\Services\TransactionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookTransactionController extends Controller
{
    public function books(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'all');

        $query = Book::with('owner')->withAvg('reviews', 'rating')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('isbn', 'like', "%{$search}%")
                  ->orWhere('location_name', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $books = $query->paginate(12)->withQueryString();

        return view('admin.books.index', compact('books', 'search', 'status'));
    }

    public function updateBookStatus(Request $request, Book $book): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:available,borrowed,unavailable'],
        ]);

        $book->update(['status' => $request->input('status')]);

        return back()->with('success', "Book \"{$book->title}\" status updated to {$book->status}.");
    }

    public function destroyBook(Book $book): RedirectResponse
    {
        $title = $book->title;
        $book->delete();

        return back()->with('success', "Book \"{$title}\" removed from the catalogue.");
    }

    public function transactions(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = BookRequest::with(['book', 'borrower', 'owner'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $transactions = $query->paginate(12)->withQueryString();

        return view('admin.transactions.index', compact('transactions', 'status'));
    }

    public function updateTransactionStatus(
        Request $request,
        BookRequest $bookRequest,
        TransactionSecurityService $securityService
    ): RedirectResponse {
        $request->validate([
            'status' => ['required', 'in:pending,approved,borrowed,returned,rejected,cancelled'],
        ]);

        $newStatus = $request->input('status');
        $oldStatus = $bookRequest->status;

        $updates = ['status' => $newStatus];
        if ($newStatus === 'approved' && !$bookRequest->approved_at) {
            $updates['approved_at'] = now();
        }
        if ($newStatus === 'returned' && !$bookRequest->returned_at) {
            $updates['returned_at'] = now();
        }

        $bookRequest->update($updates);

        if ($bookRequest->book) {
            $bookStatus = in_array($newStatus, ['approved', 'borrowed'], true) ? 'borrowed' : 'available';
            $bookRequest->book->update(['status' => $bookStatus]);
        }

        $securityService->recordTransaction(
            $bookRequest,
            (int) Auth::id(),
            "admin_status_override_{$newStatus}",
            ['from' => $oldStatus, 'to' => $newStatus, 'admin_id' => Auth::id()]
        );

        return back()->with('success', "Request #{$bookRequest->id} updated to '{$newStatus}' and logged to the SHA-256 ledger.");
    }
}