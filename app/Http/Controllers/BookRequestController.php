<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookRequest;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use App\Services\TelegramNotificationService;
use App\Services\TransactionSecurityService;
use App\Services\TrustScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookRequestController extends Controller
{
    public function __construct(
        protected TransactionSecurityService $securityService,
        protected TrustScoreService $trustService,
        protected TelegramNotificationService $telegramService
    ) {}

    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        $receivedRequests = BookRequest::where('owner_id', $user->id)
            ->with(['book', 'borrower', 'transactionRecords.actor', 'messages.sender', 'reviews.reviewer'])
            ->latest()
            ->get();

        $sentRequests = BookRequest::where('borrower_id', $user->id)
            ->with(['book', 'owner', 'transactionRecords.actor', 'messages.sender', 'reviews.reviewer'])
            ->latest()
            ->get();

        $ledgerStatus = $this->securityService->verifyLedgerIntegrity();
        $trustBreakdown = $this->trustService->recalculate($user);

        return view('book-requests.index', compact(
            'receivedRequests',
            'sentRequests',
            'ledgerStatus',
            'trustBreakdown'
        ));
    }

    public function store(Request $request, Book $book)
    {
        $userId = Auth::id();

        if ($book->user_id === $userId) {
            return back()->with('error', 'You cannot borrow your own book.');
        }

        $bookRequest = DB::transaction(function () use ($book, $userId) {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->first();

            if (!$lockedBook || $lockedBook->status !== 'available') {
                return null;
            }

            $created = BookRequest::create([
                'book_id'      => $lockedBook->id,
                'borrower_id'  => $userId,
                'owner_id'     => $lockedBook->user_id,
                'status'       => 'pending',
                'requested_at' => now(),
            ]);

            $lockedBook->update(['status' => 'requested']);

            return $created;
        });

        if (!$bookRequest) {
            return back()->with('error', 'This book is not available for borrowing.');
        }

        $this->securityService->recordTransaction(
            $bookRequest,
            $userId,
            'requested',
            ['book_title' => $book->title]
        );

        $this->telegramService->sendToUser(
            $book->owner,
            "\u{1F4DA} <b>New Borrow Request</b>\n"
            . "Book: <b>{$book->title}</b>\n"
            . "Requested by: " . Auth::user()->name . "\n"
            . "Open DLE (/my-requests) to approve and generate a 15-min handoff PIN."
        );

        return redirect()->route('book-requests.index')->with('success', 'Borrow request submitted and logged on ledger!');
    }

    public function updateStatus(Request $request, BookRequest $bookRequest)
    {
        $userId = Auth::id();

        if ($bookRequest->owner_id !== $userId) {
            abort(403);
        }

        $request->validate([
            'status' => ['required', 'in:approved,rejected,returned'],
        ]);

        $newStatus = $request->status;

        if (in_array($newStatus, ['approved', 'rejected'], true) && $bookRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved or rejected.');
        }

        if ($newStatus === 'returned' && !in_array($bookRequest->status, ['approved', 'borrowed'], true)) {
            return back()->with('error', 'Only approved or active borrowed requests can be marked as returned.');
        }

        $bookRequest->update([
            'status'      => $newStatus,
            'approved_at' => $newStatus === 'approved' ? now() : $bookRequest->approved_at,
            'returned_at' => $newStatus === 'returned' ? now() : $bookRequest->returned_at,
        ]);

        $metadata = ['new_status' => $newStatus];

        if ($newStatus === 'approved') {
            $bookRequest->book->update(['status' => 'borrowed']);
            $pin = $this->securityService->generateVerificationPin($bookRequest, 15);
            $metadata['pin_generated'] = true;
            $metadata['expires_at'] = $bookRequest->verification_expires_at->toIso8601String();

            $this->telegramService->sendToUser(
                $bookRequest->borrower,
                "\u{2705} <b>Borrow Request Approved!</b>\n"
                . "Book: <b>{$bookRequest->book->title}</b>\n"
                . "15-Min Handoff PIN: <code>{$pin}</code>\n"
                . "Meet within 200m of the pickup pin to verify handoff."
            );
        } elseif ($newStatus === 'rejected') {
            $bookRequest->book->update(['status' => 'available']);

            $this->telegramService->sendToUser(
                $bookRequest->borrower,
                "\u{274C} <b>Borrow Request Declined</b>\n"
                . "Book: <b>{$bookRequest->book->title}</b> has been marked available again by the owner."
            );
        } elseif ($newStatus === 'returned') {
            $bookRequest->book->update(['status' => 'available']);

            $this->trustService->recalculate($bookRequest->borrower);
            $this->trustService->recalculate($bookRequest->owner);

            $this->telegramService->sendToUser(
                $bookRequest->borrower,
                "\u{1F504} <b>Book Return Confirmed!</b>\n"
                . "Book: <b>{$bookRequest->book->title}</b>\n"
                . "Your Trust Score has been updated. Leave a star rating & review on /my-requests!"
            );
        }

        $this->securityService->recordTransaction(
            $bookRequest,
            $userId,
            $newStatus,
            $metadata
        );

        return back()->with('success', "Request status updated to {$newStatus}.");
    }

    public function verifyHandoff(Request $request, BookRequest $bookRequest)
    {
        $userId = Auth::id();

        if ($bookRequest->borrower_id !== $userId) {
            abort(403);
        }

        if (!in_array($bookRequest->status, ['approved', 'borrowed'], true)) {
            return back()->with('error', 'Handoff verification is only allowed for approved requests.');
        }

        if ($bookRequest->handoff_verified_at !== null) {
            return back()->with('error', 'Physical handoff has already been verified for this request.');
        }

        $validated = $request->validate([
            'verification_code' => ['required', 'string', 'size:6'],
            'latitude'          => ['required', 'numeric', 'between:-90,90'],
            'longitude'         => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->securityService->verifyHandoff(
            $bookRequest,
            $validated['verification_code'],
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            200
        );

        if (!$result['valid']) {
            return back()->with('error', $result['message']);
        }

        $this->securityService->recordTransaction(
            $bookRequest,
            $userId,
            'handoff_verified',
            ['distance_meters' => $result['distance']],
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        $this->trustService->recalculate($bookRequest->borrower);
        $this->trustService->recalculate($bookRequest->owner);

        $this->telegramService->sendToUser(
            $bookRequest->owner,
            "\u{1F4CD} <b>Geofenced Handoff Verified!</b>\n"
            . "Book: <b>{$bookRequest->book->title}</b>\n"
            . "Distance: {$result['distance']}m from pickup point. Trust Scores updated!"
        );

        return back()->with('success', $result['message'] . ' Trust Scores updated!');
    }

    public function regeneratePin(BookRequest $bookRequest)
    {
        if ($bookRequest->owner_id !== Auth::id()) {
            abort(403);
        }

        if (!in_array($bookRequest->status, ['approved', 'borrowed'], true) || $bookRequest->handoff_verified_at !== null) {
            return back()->with('error', 'A new PIN can only be generated for an approved request awaiting handoff.');
        }

        $pin = $this->securityService->generateVerificationPin($bookRequest, 15);

        $this->telegramService->sendToUser(
            $bookRequest->borrower,
            "\u{1F510} <b>New 15-Minute Handoff PIN</b>\n"
            . "Book: <b>{$bookRequest->book->title}</b>\n"
            . "New PIN: <code>{$pin}</code>"
        );

        return back()->with('success', 'New 15-minute verification PIN generated.');
    }

    public function sendMessage(Request $request, BookRequest $bookRequest)
    {
        $userId = Auth::id();

        if (!in_array($userId, [$bookRequest->owner_id, $bookRequest->borrower_id], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $receiverId = $userId === $bookRequest->owner_id
            ? $bookRequest->borrower_id
            : $bookRequest->owner_id;

        Message::create([
            'book_request_id' => $bookRequest->id,
            'sender_id'       => $userId,
            'receiver_id'     => $receiverId,
            'body'            => $validated['body'],
            'read_at'         => null,
        ]);

        $receiver = User::find($receiverId);
        $this->telegramService->sendToUser(
            $receiver,
            "\u{1F4AC} <b>New Message on DLE</b>\n"
            . "Book: <b>{$bookRequest->book->title}</b>\n"
            . "From: " . Auth::user()->name . "\n"
            . "\"" . e($validated['body']) . "\""
        );

        return back()->with('success', 'Message sent!');
    }

    public function markMessagesRead(BookRequest $bookRequest)
    {
        $userId = Auth::id();

        if (!in_array($userId, [$bookRequest->owner_id, $bookRequest->borrower_id], true)) {
            abort(403);
        }

        Message::where('book_request_id', $bookRequest->id)
            ->where('receiver_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Messages marked as read.');
    }

    public function storeReview(Request $request, BookRequest $bookRequest)
    {
        $userId = Auth::id();

        if (!in_array($userId, [$bookRequest->owner_id, $bookRequest->borrower_id], true)) {
            abort(403);
        }

        if ($bookRequest->status !== 'returned') {
            return back()->with('error', 'Reviews can only be submitted after the book has been returned.');
        }

        $alreadyReviewed = Review::where('book_request_id', $bookRequest->id)
            ->where('reviewer_id', $userId)
            ->exists();

        if ($alreadyReviewed) {
            return back()->with('error', 'You have already submitted a review for this transaction.');
        }

        $validated = $request->validate([
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $revieweeId = $userId === $bookRequest->owner_id
            ? $bookRequest->borrower_id
            : $bookRequest->owner_id;

        Review::create([
            'book_request_id' => $bookRequest->id,
            'book_id'         => $bookRequest->book_id,
            'reviewer_id'     => $userId,
            'reviewee_id'     => $revieweeId,
            'rating'          => $validated['rating'],
            'comment'         => $validated['comment'] ?? null,
        ]);

        $reviewee = User::find($revieweeId);
        if ($reviewee) {
            $updated = $this->trustService->recalculate($reviewee);

            $this->telegramService->sendToUser(
                $reviewee,
                "\u{2B50} <b>New {$validated['rating']}-Star Review Received!</b>\n"
                . "Book: <b>{$bookRequest->book->title}</b>\n"
                . "Your updated Trust Score is now <b>{$updated['trust_score']} / 100</b>."
            );
        }

        return back()->with('success', 'Rating & review submitted, and peer Trust Score updated!');
    }

    public function updateTelegramSettings(Request $request, TelegramNotificationService $telegram)
    {
        $validated = $request->validate([
            'telegram_chat_id' => ['nullable', 'string', 'max:64'],
        ]);

        $chatId = isset($validated['telegram_chat_id']) && trim($validated['telegram_chat_id']) !== ''
            ? trim($validated['telegram_chat_id'])
            : null;

        User::whereKey(Auth::id())->update([
            'telegram_chat_id' => $chatId,
        ]);

        $user = User::findOrFail(Auth::id());

        if ($request->boolean('send_test')) {
            if (!$user->telegram_chat_id) {
                return back()->with('error', 'Please enter your Telegram Chat ID before sending a test alert.');
            }

            $result = $telegram->sendToUser(
                $user,
                "\u{1F514} <b>DLE Telegram Test Notification</b>\nHello <b>{$user->name}</b>, your Telegram alerts are now active!"
            );

            if ($result['sent']) {
                return back()->with('status', 'Telegram Chat ID saved and test alert sent!');
            }

            return back()->with('error', 'Chat ID saved, but test alert failed: ' . $result['reason']);
        }

        return back()->with('status', 'Telegram notification settings saved.');
    }
}