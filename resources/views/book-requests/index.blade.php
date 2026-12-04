<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Borrowing Requests, Messaging, Trust & Ledger') }}
            </h2>
            <a href="{{ route('books.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-semibold rounded-md shadow-sm">
                ← Back to Catalogue
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Alerts --}}
            @if(session('success'))
                <div class="p-4 bg-emerald-950/80 border border-emerald-500 rounded-lg text-sm font-semibold flex items-center gap-2" style="background-color: rgba(6, 78, 59, 0.4); border-color: #10b981;">
                    <span style="color: #a7f3d0 !important;">✓ {{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-900/60 border border-red-600 rounded-lg text-sm font-semibold" style="background-color: rgba(127, 29, 29, 0.5); border-color: #ef4444; color: #fecaca !important;">
                    ⚠ {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 bg-red-900/60 border border-red-600 rounded-lg text-sm font-semibold" style="background-color: rgba(127, 29, 29, 0.5); border-color: #ef4444; color: #fecaca !important;">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Trust Score & Telegram Notification Settings Row --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Dynamic Trust Score Card -->
                <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">🛡️ My Member Trust Score</h3>
                            <p class="text-xs text-gray-400">Updated dynamically from e-KYC, 200m geofence handoffs, returns, and reviews.</p>
                        </div>
                        <div class="px-3.5 py-1.5 rounded-lg bg-indigo-950 border border-indigo-500 text-right">
                            <span class="text-xl font-extrabold text-indigo-300">{{ number_format($trustBreakdown['trust_score'] ?? auth()->user()->trust_score, 1) }}</span>
                            <span class="text-xs text-gray-400">/ 100</span>
                        </div>
                    </div>

                    @if(isset($trustBreakdown))
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-gray-700 text-xs">
                            <div class="p-2 rounded bg-gray-900/70">
                                <div class="text-gray-400">e-KYC Bonus</div>
                                <div class="font-bold text-emerald-400">+{{ $trustBreakdown['kyc_bonus'] }}</div>
                            </div>
                            <div class="p-2 rounded bg-gray-900/70">
                                <div class="text-gray-400">Handoffs ({{ $trustBreakdown['verified_handoffs'] }})</div>
                                <div class="font-bold text-emerald-400">+{{ $trustBreakdown['handoff_bonus'] }}</div>
                            </div>
                            <div class="p-2 rounded bg-gray-900/70">
                                <div class="text-gray-400">Returns ({{ $trustBreakdown['completed_returns'] }})</div>
                                <div class="font-bold text-emerald-400">+{{ $trustBreakdown['return_bonus'] }}</div>
                            </div>
                            <div class="p-2 rounded bg-gray-900/70">
                                <div class="text-gray-400">Peer Rating</div>
                                <div class="font-bold text-amber-300">
                                    {{ $trustBreakdown['average_rating'] !== null ? $trustBreakdown['average_rating'] . ' ★' : 'No ratings' }}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Telegram Notification Configuration Card -->
                <div class="bg-white dark:bg-gray-800 p-5 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 space-y-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">📲 Telegram Real-Time Notifications</h3>
                        <p class="text-xs text-gray-400">Link your Telegram Chat ID (from @userinfobot) to receive instant alerts for requests, PINs, messages, and reviews.</p>
                    </div>

                    <form method="POST" action="{{ route('book-requests.telegram.update') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
              <input type="text"
                    name="telegram_chat_id"
                    value="{{ old('telegram_chat_id', auth()->user()->telegram_chat_id) }}"
                    placeholder="e.g. 123456789"
                    class="flex-1 min-w-[200px] rounded-md bg-gray-950 border-gray-700 text-gray-100 text-sm">
                    <button type="submit" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-md text-xs font-semibold">
                        Save ID
                    </button>
                    <button type="submit" name="send_test" value="1" class="px-3 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-md text-xs font-semibold">
                        🔔 Save & Send Test
                    </button>
                </form>
                </div>
            </div>

            {{-- SHA-256 Ledger Integrity Status Banner --}}
            @if(isset($ledgerStatus))
                @if($ledgerStatus['intact'])
                    <div class="p-4 bg-emerald-950/60 border border-emerald-600 rounded-lg text-xs font-semibold flex flex-wrap justify-between items-center gap-2" style="background-color: rgba(6, 78, 59, 0.35); border-color: #10b981;">
                        <span style="color: #a7f3d0 !important;">
                            🔐 SHA-256 Audit Ledger Verified: {{ $ledgerStatus['message'] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded bg-emerald-900/80 font-mono" style="color: #6ee7b7 !important;">
                            Records Audited: {{ $ledgerStatus['total_records'] }}
                        </span>
                    </div>
                @else
                    <div class="p-4 bg-red-950/80 border border-red-500 rounded-lg text-xs font-semibold" style="background-color: rgba(127, 29, 29, 0.5); border-color: #ef4444; color: #fecaca !important;">
                        🚨 LEDGER INTEGRITY ALERT: {{ $ledgerStatus['reason'] }}
                    </div>
                @endif
            @endif

            <!-- 1. Received Requests (Owner View) -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">
                    📥 Requests for My Listed Books
                </h3>

                <div class="space-y-6">
                    @forelse($receivedRequests as $req)
                        @php
                            $unreadCount = $req->messages->where('receiver_id', auth()->id())->whereNull('read_at')->count();
                            $myReview = $req->reviews->firstWhere('reviewer_id', auth()->id());
                        @endphp

                        <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 space-y-4">
                            <!-- Top Summary Row -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                <div class="lg:col-span-4">
                                    <div class="font-bold text-gray-900 dark:text-gray-100">{{ $req->book->title }}</div>
                                    <div class="text-xs text-gray-400 mt-0.5">
                                        Borrower: <span class="text-gray-200 font-medium">{{ $req->borrower->name }}</span>
                                        (Trust: <span class="text-indigo-300 font-semibold">{{ number_format($req->borrower->trust_score, 1) }}</span>)
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">Requested: {{ $req->created_at->format('M d, Y H:i') }}</div>
                                </div>

                                <div class="lg:col-span-5">
                                    @if($req->handoff_verified_at)
                                        <div class="p-2.5 rounded border border-emerald-600/60 bg-emerald-950/40 text-xs" style="border-color: #10b981; background-color: rgba(6, 78, 59, 0.35);">
                                            <span class="font-semibold" style="color: #a7f3d0 !important;">✓ Handoff Verified ({{ $req->distance_meters }}m from pickup)</span>
                                        </div>
                                    @elseif($req->status === 'approved')
                                        <div class="p-2.5 rounded border border-indigo-500/50 bg-gray-900/80 text-xs space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-gray-400">6-Digit Handoff PIN:</span>
                                                <span class="px-2.5 py-0.5 bg-indigo-950 border border-indigo-500 rounded font-mono text-sm font-bold tracking-widest text-indigo-200">
                                                    {{ $req->verification_code ?? '------' }}
                                                </span>
                                            </div>
                                            @if($req->verification_expires_at)
                                                <div class="{{ now()->greaterThan($req->verification_expires_at) ? 'text-red-400' : 'text-amber-300' }}">
                                                    ⏱ {{ now()->greaterThan($req->verification_expires_at) ? 'Expired' : 'Valid until ' . $req->verification_expires_at->format('H:i:s') }}
                                                </div>
                                            @endif
                                            <form method="POST" action="{{ route('book-requests.regenerate-pin', $req) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded text-[11px] font-semibold">
                                                    ↻ Regenerate 15-Min PIN
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-800 text-gray-300">
                                            Status: {{ ucfirst($req->status) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="lg:col-span-3 flex flex-wrap lg:justify-end items-center gap-2">
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full 
                                        {{ $req->status === 'approved' ? 'bg-emerald-900 text-emerald-200' : '' }}
                                        {{ $req->status === 'pending' ? 'bg-amber-900 text-amber-200' : '' }}
                                        {{ $req->status === 'rejected' ? 'bg-red-900 text-red-200' : '' }}
                                        {{ $req->status === 'returned' ? 'bg-blue-900 text-blue-200' : '' }}">
                                        {{ ucfirst($req->status) }}
                                    </span>

                                    @if($req->status === 'pending')
                                        <form method="POST" action="{{ route('book-requests.update-status', $req) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('book-requests.update-status', $req) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded text-xs font-semibold">Reject</button>
                                        </form>
                                    @elseif($req->status === 'approved')
                                        <form method="POST" action="{{ route('book-requests.update-status', $req) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="returned">
                                            <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-xs font-semibold">Mark Returned</button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <!-- Member Communication & Read Status Panel -->
                            <div class="pt-3 border-t border-gray-800 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-gray-300 flex items-center gap-2">
                                        <span>💬 Meetup Coordination Messages ({{ $req->messages->count() }})</span>
                                        @if($unreadCount > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white text-[11px]">{{ $unreadCount }} Unread</span>
                                        @endif
                                    </div>

                                    @if($unreadCount > 0)
                                        <form method="POST" action="{{ route('book-requests.messages.read', $req) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded text-[11px] font-semibold">
                                                ✓ Mark Incoming as Read
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($req->messages->isNotEmpty())
                                    <div class="max-h-36 overflow-y-auto space-y-1.5 p-2.5 rounded bg-gray-950/70 border border-gray-800 text-xs">
                                        @foreach($req->messages as $msg)
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="font-semibold {{ $msg->sender_id === auth()->id() ? 'text-indigo-400' : 'text-emerald-400' }}">
                                                        {{ $msg->sender_id === auth()->id() ? 'You' : $msg->sender->name }}:
                                                    </span>
                                                    <span class="text-gray-200">{{ $msg->body }}</span>
                                                </div>
                                                <span class="text-[10px] shrink-0 {{ $msg->isRead() ? 'text-emerald-400' : 'text-gray-500' }}">
                                                    {{ $msg->created_at->format('H:i') }} · {{ $msg->isRead() ? '✓ Read' : 'Sent' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('book-requests.messages.store', $req) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="body" required maxlength="1000" placeholder="Message {{ $req->borrower->name }} about pickup time or landmark..."
                                        class="flex-1 px-3 py-1.5 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded focus:ring-indigo-500">
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded">
                                        Send
                                    </button>
                                </form>
                            </div>

                            <!-- Post-Return Rating & Review Panel -->
                            @if($req->status === 'returned')
                                <div class="pt-3 border-t border-gray-800 text-xs">
                                    @if($myReview)
                                        <div class="p-2.5 rounded bg-amber-950/30 border border-amber-600/40 text-amber-200">
                                            ⭐ You rated {{ $req->borrower->name }} <strong>{{ $myReview->rating }}/5</strong>
                                            @if($myReview->comment) — "{{ $myReview->comment }}" @endif
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('book-requests.reviews.store', $req) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <span class="font-semibold text-amber-300">⭐ Rate Borrower ({{ $req->borrower->name }}):</span>
                                            <select name="rating" required class="px-2.5 py-1 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded">
                                                <option value="5">5 ★ - Excellent</option>
                                                <option value="4">4 ★ - Good</option>
                                                <option value="3">3 ★ - Fair</option>
                                                <option value="2">2 ★ - Late / Issue</option>
                                                <option value="1">1 ★ - Poor</option>
                                            </select>
                                            <input type="text" name="comment" maxlength="1000" placeholder="Optional feedback..."
                                                class="flex-1 min-w-[180px] px-2.5 py-1 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded">
                                            <button type="submit" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded">
                                                Submit Review
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-center text-gray-500 py-4">No requests received yet for your books.</p>
                    @endforelse
                </div>
            </div>

            <!-- 2. Sent Requests (Borrower View) -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-4">
                    📤 My Outgoing Borrow Requests
                </h3>

                <div class="space-y-6">
                    @forelse($sentRequests as $req)
                        @php
                            $unreadCount = $req->messages->where('receiver_id', auth()->id())->whereNull('read_at')->count();
                            $myReview = $req->reviews->firstWhere('reviewer_id', auth()->id());
                        @endphp

                        <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 space-y-4">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                <div class="lg:col-span-4">
                                    <div class="font-bold text-gray-900 dark:text-gray-100">{{ $req->book->title }}</div>
                                    <div class="text-xs text-gray-400 mt-0.5">
                                        Owner: <span class="text-gray-200 font-medium">{{ $req->owner->name }}</span>
                                        (Trust: <span class="text-indigo-300 font-semibold">{{ number_format($req->owner->trust_score, 1) }}</span>)
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">📍 {{ $req->book->location_name ?? 'Location unspecified' }}</div>
                                </div>

                                <div class="lg:col-span-8">
                                    @if($req->handoff_verified_at)
                                        <div class="p-2.5 rounded border border-emerald-600/60 bg-emerald-950/40 text-xs" style="border-color: #10b981; background-color: rgba(6, 78, 59, 0.35);">
                                            <span class="font-semibold" style="color: #a7f3d0 !important;">
                                                ✓ Physical Handoff Verified ({{ $req->distance_meters }}m from pickup) on {{ $req->handoff_verified_at->format('M d, Y H:i') }}
                                            </span>
                                        </div>
                                    @elseif($req->status === 'approved')
                                        <form method="POST" action="{{ route('book-requests.verify-handoff', $req) }}" class="p-3 bg-gray-900/80 border border-gray-700 rounded-lg space-y-2">
                                            @csrf
                                            <div class="text-xs text-gray-300 font-medium">Enter the owner's 6-digit PIN within 200m of pickup:</div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <input type="text" name="verification_code" maxlength="6" pattern="\d{6}" required placeholder="6-Digit PIN"
                                                    class="w-28 px-2.5 py-1.5 text-xs font-mono tracking-widest border-gray-700 bg-gray-950 text-gray-100 rounded">
                                                <input type="number" step="any" id="lat-{{ $req->id }}" name="latitude" required placeholder="Latitude"
                                                    class="w-32 px-2.5 py-1.5 text-xs border-gray-700 bg-gray-950 text-gray-100 rounded">
                                                <input type="number" step="any" id="lng-{{ $req->id }}" name="longitude" required placeholder="Longitude"
                                                    class="w-32 px-2.5 py-1.5 text-xs border-gray-700 bg-gray-950 text-gray-100 rounded">
                                                <button type="button" data-request-id="{{ $req->id }}" onclick="fillRequestGps(this.dataset.requestId)" class="px-2.5 py-1.5 bg-gray-700 hover:bg-gray-600 text-white rounded text-xs font-semibold">
                                                📍 Get My GPS
                                                </button>
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold">
                                                    ✓ Verify Pickup
                                                </button>
                                            </div>
                                            <span id="gps-msg-{{ $req->id }}" class="text-xs text-indigo-400"></span>
                                        </form>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-800 text-amber-300">
                                            Status: {{ ucfirst($req->status) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Member Communication & Read Status Panel -->
                            <div class="pt-3 border-t border-gray-800 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-gray-300 flex items-center gap-2">
                                        <span>💬 Meetup Coordination Messages ({{ $req->messages->count() }})</span>
                                        @if($unreadCount > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white text-[11px]">{{ $unreadCount }} Unread</span>
                                        @endif
                                    </div>

                                    @if($unreadCount > 0)
                                        <form method="POST" action="{{ route('book-requests.messages.read', $req) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded text-[11px] font-semibold">
                                                ✓ Mark Incoming as Read
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($req->messages->isNotEmpty())
                                    <div class="max-h-36 overflow-y-auto space-y-1.5 p-2.5 rounded bg-gray-950/70 border border-gray-800 text-xs">
                                        @foreach($req->messages as $msg)
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="font-semibold {{ $msg->sender_id === auth()->id() ? 'text-indigo-400' : 'text-emerald-400' }}">
                                                        {{ $msg->sender_id === auth()->id() ? 'You' : $msg->sender->name }}:
                                                    </span>
                                                    <span class="text-gray-200">{{ $msg->body }}</span>
                                                </div>
                                                <span class="text-[10px] shrink-0 {{ $msg->isRead() ? 'text-emerald-400' : 'text-gray-500' }}">
                                                    {{ $msg->created_at->format('H:i') }} · {{ $msg->isRead() ? '✓ Read' : 'Sent' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('book-requests.messages.store', $req) }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="text" name="body" required maxlength="1000" placeholder="Message {{ $req->owner->name }} about pickup time or landmark..."
                                        class="flex-1 px-3 py-1.5 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded focus:ring-indigo-500">
                                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded">
                                        Send
                                    </button>
                                </form>
                            </div>

                            <!-- Post-Return Book & Owner Rating Panel -->
                            @if($req->status === 'returned')
                                <div class="pt-3 border-t border-gray-800 text-xs">
                                    @if($myReview)
                                        <div class="p-2.5 rounded bg-amber-950/30 border border-amber-600/40 text-amber-200">
                                            ⭐ You rated this book & owner <strong>{{ $myReview->rating }}/5</strong>
                                            @if($myReview->comment) — "{{ $myReview->comment }}" @endif
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('book-requests.reviews.store', $req) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <span class="font-semibold text-amber-300">⭐ Rate Book & Owner ({{ $req->owner->name }}):</span>
                                            <select name="rating" required class="px-2.5 py-1 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded">
                                                <option value="5">5 ★ - Excellent</option>
                                                <option value="4">4 ★ - Good</option>
                                                <option value="3">3 ★ - Fair</option>
                                                <option value="2">2 ★ - Condition Issue</option>
                                                <option value="1">1 ★ - Poor</option>
                                            </select>
                                            <input type="text" name="comment" maxlength="1000" placeholder="Share a review of the book condition & handoff..."
                                                class="flex-1 min-w-[180px] px-2.5 py-1 text-xs bg-gray-950 border-gray-700 text-gray-100 rounded">
                                            <button type="submit" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded">
                                                Submit Review
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-center text-gray-500 py-4">You haven't requested any books yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- 3. Immutable SHA-256 Transaction Hash Audit Ledger -->
            @php
                $allRecords = $receivedRequests->pluck('transactionRecords')
                    ->merge($sentRequests->pluck('transactionRecords'))
                    ->flatten()
                    ->unique('id')
                    ->sortByDesc('id');
            @endphp

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="mb-4">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                        🔗 SHA-256 Transaction Hash Ledger
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Every borrow, approval, geofenced handoff, and return is cryptographically chained to the previous record's SHA-256 hash.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400">
                        <thead class="uppercase bg-gray-100 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2.5">Log #</th>
                                <th class="px-3 py-2.5">Action</th>
                                <th class="px-3 py-2.5">Actor</th>
                                <th class="px-3 py-2.5">GPS Coordinates</th>
                                <th class="px-3 py-2.5">Previous SHA-256 Hash</th>
                                <th class="px-3 py-2.5">Current SHA-256 Hash</th>
                                <th class="px-3 py-2.5">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 font-mono">
                            @forelse($allRecords as $record)
                                <tr class="bg-white dark:bg-gray-800">
                                    <td class="px-3 py-3 text-gray-300 font-bold">#{{ $record->id }}</td>
                                    <td class="px-3 py-3 font-sans">
                                        <span class="px-2 py-0.5 rounded bg-indigo-950 border border-indigo-700 text-indigo-200 font-semibold">
                                            {{ strtoupper($record->action) }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 font-sans text-gray-200">
                                        {{ $record->actor->name ?? 'User #' . $record->actor_id }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-400">
                                        @if($record->latitude && $record->longitude)
                                            {{ number_format($record->latitude, 5) }}, {{ number_format($record->longitude, 5) }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-gray-500" title="{{ $record->previous_hash }}">
                                        {{ substr($record->previous_hash, 0, 14) }}...
                                    </td>
                                    <td class="px-3 py-3 text-emerald-400 font-semibold" title="{{ $record->current_hash }}">
                                        {{ substr($record->current_hash, 0, 14) }}...
                                    </td>
                                    <td class="px-3 py-3 font-sans text-gray-400">
                                        {{ $record->created_at->format('M d, H:i:s') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center font-sans text-gray-500">
                                        No SHA-256 transaction records logged yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        function fillRequestGps(requestId) {
            const msg = document.getElementById(`gps-msg-${requestId}`);
            if (!navigator.geolocation) {
                msg.textContent = 'Geolocation not supported.';
                return;
            }
            msg.textContent = 'Locating...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById(`lat-${requestId}`).value = pos.coords.latitude.toFixed(7);
                    document.getElementById(`lng-${requestId}`).value = pos.coords.longitude.toFixed(7);
                    msg.textContent = '✓ GPS captured';
                },
                () => {
                    msg.textContent = 'Permission denied—enter coordinates manually to test.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }
    </script>
</x-app-layout>