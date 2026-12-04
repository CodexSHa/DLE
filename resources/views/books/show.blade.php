<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $book->title }}
            </h2>
            <a href="{{ route('books.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-semibold rounded-md shadow-sm">
                ← Back to Catalogue
            </a>
        </div>
    </x-slot>

    {{-- Leaflet.js CSS (No API Key Required) --}}
    @if($book->latitude && $book->longitude)
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    @endif

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Book Rating, Owner Trust Score & Peer Reviews -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                            ⭐ Book Ratings & Community Reviews
                        </h3>
                        <p class="text-xs text-gray-400">
                            Owner Trust Score: <strong class="text-indigo-300">{{ number_format($book->owner->trust_score ?? 50, 1) }} / 100</strong>
                        </p>
                    </div>

                    @php $avgRating = $book->averageRating(); @endphp
                    <div class="px-3 py-1.5 rounded-lg bg-amber-950/40 border border-amber-500/50 text-xs font-bold text-amber-300">
                        {{ $avgRating !== null ? "★ {$avgRating} / 5.0 ({$book->reviews->count()} reviews)" : 'No ratings yet' }}
                    </div>
                </div>

                @forelse($book->reviews()->with('reviewer')->latest()->get() as $review)
                    <div class="p-3.5 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                        <div class="flex justify-between items-center">
                            <span class="font-semibold text-gray-200">{{ $review->reviewer->name }}</span>
                            <span class="text-amber-400 font-bold">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </div>
                        @if($review->comment)
                            <p class="text-gray-300">{{ $review->comment }}</p>
                        @endif
                        <div class="text-[11px] text-gray-500">{{ $review->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <p class="text-xs text-gray-500">No reviews submitted for this book yet. Reviews unlock after a borrow transaction is marked returned.</p>
                @endforelse
            </div>

            @if(session('success'))
                <div class="p-4 bg-emerald-950/80 border border-emerald-500 rounded-lg text-sm font-semibold flex items-center gap-2" style="background-color: rgba(6, 78, 59, 0.4); border-color: #10b981;">
                    <span class="text-emerald-200" style="color: #a7f3d0 !important;">✓ {{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-900/60 border border-red-600 text-red-100 rounded-lg text-sm font-semibold" style="background-color: rgba(127, 29, 29, 0.5); border-color: #ef4444; color: #fecaca !important;">
                    ⚠ {{ session('error') }}
                </div>
            @endif

            <!-- Main Book Details Card -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="grid grid-cols-1 md:grid-cols-3">
                    <!-- Cover Image -->
                    <div class="bg-gray-100 dark:bg-gray-900 flex items-center justify-center p-6 border-b md:border-b-0 md:border-r border-gray-200 dark:border-gray-700">
                        @if($book->cover_image)
                            <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->title }}" class="max-h-80 w-auto rounded-lg shadow-md object-cover">
                        @else
                            <div class="h-64 w-44 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-700 flex items-center justify-center text-gray-400 text-sm">
                                No Cover Image
                            </div>
                        @endif
                    </div>

                    <!-- Book Metadata & Actions -->
                    <div class="md:col-span-2 p-6 flex flex-col justify-between space-y-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap justify-between items-start gap-2">
                                <div>
                                    <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $book->title }}</h1>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">by {{ $book->author }}</p>
                                </div>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                    {{ $book->status === 'available' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : '' }}
                                    {{ $book->status === 'requested' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200' : '' }}
                                    {{ $book->status === 'borrowed' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : '' }}
                                    {{ $book->status === 'unavailable' ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' : '' }}">
                                    {{ ucfirst($book->status) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-sm border-t border-gray-200 dark:border-gray-700">
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Owner:</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-200 ml-1">{{ $book->owner->name }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Condition:</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-200 ml-1">{{ ucwords(str_replace('_', ' ', $book->condition)) }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">ISBN:</span>
                                    <span class="font-mono text-gray-900 dark:text-gray-200 ml-1">{{ $book->isbn ?? 'N/A' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400">Pickup Area:</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-200 ml-1">{{ $book->location_name ?? 'Unspecified' }}</span>
                                </div>
                            </div>

                            @if($book->description)
                                <div class="pt-2">
                                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Description</h3>
                                    <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $book->description }}</p>
                                </div>
                            @endif
                        </div>

                        <!-- Action Controls -->
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center gap-3">
                            @auth
                                @if(auth()->id() === $book->user_id)
                                    <a href="{{ route('books.edit', $book) }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-md shadow-sm transition">
                                        Edit Book Listing
                                    </a>
                                    <form method="POST" action="{{ route('books.destroy', $book) }}" onsubmit="return confirm('Delete this book listing permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-md shadow-sm transition">
                                            Delete Listing
                                        </button>
                                    </form>
                                @elseif($book->status === 'available')
                                    <form method="POST" action="{{ route('book-requests.store', $book) }}">
                                        @csrf
                                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-md shadow-sm transition">
                                            Request to Borrow
                                        </button>
                                    </form>
                                @else
                                    <span class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-sm font-semibold rounded-md">
                                        Currently {{ ucfirst($book->status) }}
                                    </span>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-md">
                                    Log in to Request Borrow
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>

            <!-- Interactive 200m Pickup Geofence Map -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-4">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            🗺️ Pickup Geofence Zone (200m Handoff Radius)
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Borrowers must be inside the shaded 200-meter circle when entering the owner's 6-digit verification PIN.
                        </p>
                    </div>

                    @if($book->latitude && $book->longitude)
                        <div class="flex items-center gap-3">
                            <span id="distance-preview" class="text-xs font-semibold text-indigo-400"></span>
                            <button type="button" onclick="checkViewerDistance()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                                📍 Check My Distance
                            </button>
                        </div>
                    @endif
                </div>

@if($book->latitude && $book->longitude)
                    {{-- Explicit height ensures Leaflet renders without rebuilding Vite CSS --}}
                    <div id="pickup-geofence-map"
                        data-lat="{{ (float) $book->latitude }}"
                        data-lng="{{ (float) $book->longitude }}"
                        data-label="{{ $book->location_name ?? 'Book Pickup Point' }}"
                        style="height: 320px; width: 100%;"
                        class="rounded-lg border border-gray-300 dark:border-gray-700 relative z-0"></div>                         <div class="flex flex-wrap justify-between items-center text-xs text-gray-500 dark:text-gray-400">
                        <span>Pinned Coordinates: <strong class="font-mono text-gray-300">{{ number_format((float) $book->latitude, 7) }}, {{ number_format((float) $book->longitude, 7) }}</strong></span>
                        <span>Map data © OpenStreetMap contributors</span>
                    </div>
                @else
                    <div class="p-6 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-dashed border-gray-300 dark:border-gray-700 text-center text-sm text-gray-500 dark:text-gray-400">
                        The owner has not pinned GPS coordinates for this book yet. Geofenced meetup verification requires coordinates to be set on the listing.
                    </div>
                @endif
            </div>

        </div>
    </div>

    @if($book->latitude && $book->longitude)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            const mapEl = document.getElementById('pickup-geofence-map');
            const pickupLat = parseFloat(mapEl.dataset.lat);
            const pickupLng = parseFloat(mapEl.dataset.lng);
            const pickupLabel = mapEl.dataset.label || 'Book Pickup Point';

            const map = L.map('pickup-geofence-map').setView([pickupLat, pickupLng], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            setTimeout(() => map.invalidateSize(), 200);

            // Pickup Center Pin
            const pickupMarker = L.marker([pickupLat, pickupLng]).addTo(map);
            pickupMarker.bindPopup(`<strong>${pickupLabel}</strong><br>Pickup Center (${pickupLat.toFixed(5)}, ${pickupLng.toFixed(5)})`).openPopup();

            // 200-Meter Geofence Boundary Circle
            const geofenceCircle = L.circle([pickupLat, pickupLng], {
                radius: 200,
                color: '#10b981',
                fillColor: '#10b981',
                fillOpacity: 0.2,
                weight: 2
            }).addTo(map);

            let userMarker = null;
            let userLine = null;

            function haversineMeters(lat1, lon1, lat2, lon2) {
                const R = 6371000;
                const dLat = (lat2 - lat1) * Math.PI / 180;
                const dLon = (lon2 - lon1) * Math.PI / 180;
                const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                          Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                          Math.sin(dLon / 2) * Math.sin(dLon / 2);
                return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
            }

            function checkViewerDistance() {
                const preview = document.getElementById('distance-preview');
                if (!navigator.geolocation) {
                    preview.textContent = 'Geolocation not supported.';
                    return;
                }

                preview.textContent = 'Locating you...';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const uLat = pos.coords.latitude;
                        const uLng = pos.coords.longitude;
                        const meters = Math.round(haversineMeters(pickupLat, pickupLng, uLat, uLng));

                        if (userMarker) map.removeLayer(userMarker);
                        if (userLine) map.removeLayer(userLine);

                        userMarker = L.marker([uLat, uLng]).addTo(map)
                            .bindPopup(`<strong>Your Current Location</strong><br>${meters}m from pickup center`).openPopup();

                        userLine = L.polyline([[pickupLat, pickupLng], [uLat, uLng]], {
                            color: '#6366f1',
                            weight: 2,
                            dashArray: '6, 6'
                        }).addTo(map);

                        const bounds = L.latLngBounds([[pickupLat, pickupLng], [uLat, uLng]]);
                        map.fitBounds(bounds.pad(0.3));

                        if (meters <= 200) {
                            preview.style.color = '#34d399';
                            preview.textContent = `✓ Inside 200m zone (${meters}m away)`;
                        } else {
                            preview.style.color = '#fbbf24';
                            preview.textContent = `⚠ Outside zone (${meters}m away)`;
                        }
                    },
                    () => {
                        preview.textContent = 'Location permission denied.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }
        </script>
    @endif
</x-app-layout>