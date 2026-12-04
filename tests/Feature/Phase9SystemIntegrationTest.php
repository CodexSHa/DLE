<?php

use App\Models\Book;
use App\Models\BookRequest;
use App\Models\Kyc;
use App\Models\TransactionRecord;
use App\Models\User;
use App\Services\TransactionSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.telegram.bot_token' => '123456789:TEST_TELEGRAM_BOT_TOKEN']);
    config(['services.kycaid.api_token' => 'test_kycaid_token']);

    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['username' => 'dle_test_bot']], 200),
        '*'                  => Http::response(['status' => 'completed'], 200),
    ]);
});

test('1. registration validates invalid inputs and registers new member cleanly', function () {
    // Invalid registration (missing name/address, bad email, short mismatched password)
    $this->post('/register', [
        'name'                  => '',
        'email'                 => 'not-an-email',
        'address'               => '',
        'password'              => '123',
        'password_confirmation' => '456',
    ])->assertSessionHasErrors(['name', 'email', 'address', 'password']);

    // Valid registration with required address field
    $response = $this->post('/register', [
        'name'                  => 'Ahmad Tester',
        'email'                 => 'ahmad@example.com',
        'phone_number'          => '0123456789',
        'address'               => 'Kolej Tun Dr Ismail, UiTM Kampus Jasin, Melaka',
        'password'              => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect('/dashboard');
    $this->assertDatabaseHas('users', [
        'email'   => 'ahmad@example.com',
        'address' => 'Kolej Tun Dr Ismail, UiTM Kampus Jasin, Melaka',
        'role'    => 'user',
    ]);
});

test('2. access restrictions enforce guest, e-KYC states, and admin role boundaries', function () {
    $member = User::factory()->create([
        'role'                => 'user',
        'verification_status' => 'unverified',
        'kyc_status'          => 'unverified',
    ]);

    $admin = User::factory()->create([
        'role'                => 'admin',
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
    ]);

    // Guest blocked from verified routes and admin routes
    $this->get('/books/create')->assertRedirect('/login');
    $this->get('/admin/dashboard')->assertRedirect('/login');

    // Unverified member blocked by EnsureKycVerified
    $this->actingAs($member)
        ->get('/books/create')
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('warning');

    // Pending KYC still blocked
    $kyc = Kyc::create([
        'user_id' => $member->id,
        'status'  => 'pending',
    ]);

    $this->actingAs($member->fresh())
        ->get('/my-requests')
        ->assertRedirect(route('profile.edit'));

    // Non-admin member blocked from all /admin/* endpoints with 403 Forbidden
    $this->actingAs($member->fresh())->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($member->fresh())->get('/admin/kyc')->assertForbidden();
    $this->actingAs($member->fresh())->get('/admin/ledger')->assertForbidden();

    // Admin declines first -> member stays blocked
    $this->actingAs($admin)
        ->patch(route('admin.kyc.update-status', $kyc), [
            'status'           => 'declined',
            'rejection_reason' => 'Blurry IC photo',
        ])
        ->assertSessionHas('success');

    expect($member->fresh()->verification_status)->toBe('rejected');
    $this->actingAs($member->fresh())->get('/books/create')->assertRedirect(route('profile.edit'));

    // Admin approves -> member unlocks verified routes
    $this->actingAs($admin)
        ->patch(route('admin.kyc.update-status', $kyc), [
            'status' => 'approved',
        ])
        ->assertSessionHas('success');

    expect($member->fresh()->verification_status)->toBe('verified');
    $this->actingAs($member->fresh())->get('/books/create')->assertOk();
});

test('3. book listing rejects invalid inputs, supports spatial search, and blocks unavailable or self-borrows', function () {
    $owner = User::factory()->create([
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
    ]);
    $borrower = User::factory()->create([
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
    ]);

    // Invalid coordinates & invalid condition
    $this->actingAs($owner)
        ->post(route('books.store'), [
            'title'     => '',
            'author'    => 'Robert C. Martin',
            'condition' => 'destroyed',
            'latitude'  => 145.0,
            'longitude' => -250.0,
        ])
        ->assertSessionHasErrors(['title', 'condition', 'latitude', 'longitude']);

    // Valid book creation
    $this->actingAs($owner)
        ->post(route('books.store'), [
            'title'         => 'Clean Code',
            'author'        => 'Robert C. Martin',
            'isbn'          => '9780132350884',
            'condition'     => 'like_new',
            'location_name' => 'UiTM Jasin Library',
            'latitude'      => 2.2214000,
            'longitude'     => 102.4531000,
        ])
        ->assertRedirect(route('books.index'));

    $book = Book::firstOrFail();

    // Spatial search radius filter works
    $this->get('/books?lat=2.2214&lng=102.4531&radius=5')
        ->assertOk()
        ->assertSee('Clean Code');

    // Owner cannot borrow own book
    $this->actingAs($owner)
        ->post(route('book-requests.store', $book))
        ->assertSessionHas('error', 'You cannot borrow your own book.');

    // Borrower requests available book -> succeeds
    $this->actingAs($borrower)
        ->post(route('book-requests.store', $book))
        ->assertRedirect(route('book-requests.index'));

    expect($book->fresh()->status)->toBe('requested');

    // Owner cannot delete book while borrow request is active
    $this->actingAs($owner)
        ->delete(route('books.destroy', $book))
        ->assertSessionHas('error');

    // Third user cannot borrow an unavailable/requested book
    $thirdUser = User::factory()->create([
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
    ]);

    $this->actingAs($thirdUser)
        ->post(route('book-requests.store', $book))
        ->assertSessionHas('error', 'This book is not available for borrowing.');
});

test('4. full lifecycle from request through location failures, 200m handoff, return, review, notifications, and SHA-256 ledger tamper detection', function () {
    $owner = User::factory()->create([
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
        'telegram_chat_id'    => '11111111',
        'trust_score'         => 80.00,
    ]);
    $borrower = User::factory()->create([
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
        'telegram_chat_id'    => '22222222',
        'trust_score'         => 80.00,
    ]);
    $admin = User::factory()->create([
        'role'                => 'admin',
        'verification_status' => 'verified',
        'kyc_status'          => 'completed',
    ]);

    $book = Book::create([
        'user_id'       => $owner->id,
        'title'         => 'Designing Data-Intensive Applications',
        'author'        => 'Martin Kleppmann',
        'condition'     => 'good',
        'status'        => 'available',
        'location_name' => 'UiTM Jasin Lobby',
        'latitude'      => 2.2214000,
        'longitude'     => 102.4531000,
    ]);

    // Step A: Borrower submits request
    $this->actingAs($borrower)->post(route('book-requests.store', $book));
    $bookRequest = BookRequest::firstOrFail();

    // Cannot mark pending request directly as returned
    $this->actingAs($owner)
        ->patch(route('book-requests.update-status', $bookRequest), ['status' => 'returned'])
        ->assertSessionHas('error');

    // Step B: Owner approves request -> generates 6-digit PIN
    $this->actingAs($owner)
        ->patch(route('book-requests.update-status', $bookRequest), ['status' => 'approved'])
        ->assertSessionHas('success');

    $bookRequest->refresh();
    $validPin = $bookRequest->verification_code;
    expect($validPin)->toHaveLength(6);

    // Step C: In-app messaging & unread counters
    $this->actingAs($borrower)
        ->post(route('book-requests.messages.store', $bookRequest), ['body' => 'On my way to the lobby!'])
        ->assertSessionHas('success');

    expect($owner->unreadMessagesCount())->toBe(1);

    $this->actingAs($owner)
        ->patch(route('book-requests.messages.read', $bookRequest))
        ->assertSessionHas('success');

    expect($owner->unreadMessagesCount())->toBe(0);

    // Step D: Location failure (> 200m away) & invalid PIN failure
    $this->actingAs($borrower)
        ->post(route('book-requests.verify-handoff', $bookRequest), [
            'verification_code' => $validPin,
            'latitude'          => 2.2400000, // ~2.07 km away
            'longitude'         => 102.4531000,
        ])
        ->assertSessionHas('error');

    $this->actingAs($borrower)
        ->post(route('book-requests.verify-handoff', $bookRequest), [
            'verification_code' => '000000',
            'latitude'          => 2.2214000,
            'longitude'         => 102.4531000,
        ])
        ->assertSessionHas('error');

    // Step E: Valid handoff within 200m (~11m away)
    $this->actingAs($borrower)
        ->post(route('book-requests.verify-handoff', $bookRequest), [
            'verification_code' => $validPin,
            'latitude'          => 2.2215000,
            'longitude'         => 102.4531000,
        ])
        ->assertSessionHas('success');

    expect($bookRequest->fresh()->handoff_verified_at)->not->toBeNull();

    // Step F: Owner confirms return -> book becomes available again
    $this->actingAs($owner)
        ->patch(route('book-requests.update-status', $bookRequest), ['status' => 'returned'])
        ->assertSessionHas('success');

    expect($book->fresh()->status)->toBe('available');

    // Step G: Peer review & duplicate review guard
    $this->actingAs($borrower)
        ->post(route('book-requests.reviews.store', $bookRequest), [
            'rating'  => 5,
            'comment' => 'Smooth handoff and clean book!',
        ])
        ->assertSessionHas('success');

    $this->actingAs($borrower)
        ->post(route('book-requests.reviews.store', $bookRequest), [
            'rating' => 4,
        ])
        ->assertSessionHas('error');

    expect($book->fresh()->averageRating())->toBe(5.0);

    // Step H: SHA-256 Ledger Integrity Verification (Intact vs Tampered)
    $securityService = app(TransactionSecurityService::class);
    $intactCheck = $securityService->verifyLedgerIntegrity();
    expect($intactCheck['intact'])->toBeTrue();
    expect($intactCheck['total_records'])->toBe(4); // requested, approved, handoff_verified, returned

    $this->actingAs($admin)
        ->get(route('admin.ledger.index'))
        ->assertOk()
        ->assertSee('Cryptographic Hash Chain Verified Intact');

    // Simulate direct database tampering on block #2
    $secondRecord = TransactionRecord::orderBy('id')->skip(1)->firstOrFail();
    $secondRecord->update(['action' => 'tampered_action']);

    $tamperCheck = $securityService->verifyLedgerIntegrity();
    expect($tamperCheck['intact'])->toBeFalse();
    expect($tamperCheck['broken_id'])->toBe($secondRecord->id);

    $this->actingAs($admin)
        ->get(route('admin.ledger.index'))
        ->assertOk()
        ->assertSee("Ledger Tampering Detected at Record #{$secondRecord->id}");
});