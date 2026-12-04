<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center flex-wrap gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Shared Book Catalogue') }}
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('book-requests.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-semibold rounded-md shadow-sm">
                    📋 My Requests
                </a>
                <a href="{{ route('books.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-md shadow-sm">
                    + Add Book for Sharing
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-emerald-100 dark:bg-emerald-950 border border-emerald-400 dark:border-emerald-600 rounded-lg text-sm font-semibold flex items-center gap-2" style="background-color: rgba(6, 78, 59, 0.4); border-color: #10b981;">
                    <span class="text-emerald-200" style="color: #a7f3d0 !important;">✓ {{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-red-900/50 border border-red-700 text-red-100 rounded-lg text-sm font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Keyword & Spatial Radius Filter Bar -->
            <form id="catalogue-filter-form" method="GET" action="{{ route('books.index') }}" class="bg-white dark:bg-gray-800 p-4 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <!-- Keyword Input -->
                    <div class="md:col-span-5">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title, author, or pickup area..."
                            class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:ring-indigo-500">
                    </div>

                    <!-- Radius Dropdown -->
                    <div class="md:col-span-3">
                        <select name="radius" id="radius-select" class="w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm focus:ring-indigo-500">
                            <option value="" {{ request('radius') === null || request('radius') === '' ? 'selected' : '' }}>All Distances (Sort Nearest)</option>
                            <option value="1" {{ request('radius') == '1' ? 'selected' : '' }}>Within 1 km</option>
                            <option value="5" {{ request('radius') == '5' ? 'selected' : '' }}>Within 5 km</option>
                            <option value="10" {{ request('radius') == '10' ? 'selected' : '' }}>Within 10 km</option>
                            <option value="25" {{ request('radius') == '25' ? 'selected' : '' }}>Within 25 km</option>
                            <option value="50" {{ request('radius') == '50' ? 'selected' : '' }}>Within 50 km</option>
                        </select>
                    </div>

                    <!-- Spatial & Submit Controls -->
                    <div class="md:col-span-4 flex items-center gap-2">
                        <button type="button" onclick="locateNearbyBooks()" class="px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-xs font-semibold whitespace-nowrap transition">
                            📍 Near Me
                        </button>
                        <button type="submit" class="flex-1 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md text-sm font-semibold transition">
                            Filter
                        </button>
                        @if(request()->hasAny(['search', 'lat', 'lng', 'radius']))
                            <a href="{{ route('books.index') }}" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-md text-xs font-semibold whitespace-nowrap">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Coordinates Bar (Auto-filled via GPS or editable for testing) -->
                <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-gray-200 dark:border-gray-700 text-xs">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">Reference GPS:</span>
                    <input type="number" step="any" id="filter-lat" name="lat" value="{{ request('lat') }}" placeholder="Latitude (e.g. 2.2743)"
                        class="w-36 px-2.5 py-1 text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded">
                    <input type="number" step="any" id="filter-lng" name="lng" value="{{ request('lng') }}" placeholder="Longitude (e.g. 102.4448)"
                        class="w-36 px-2.5 py-1 text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded">

                    <span id="nearby-status" class="text-indigo-400 font-medium">
                        @if($hasCoordinates)
                            ✓ Sorting by distance from ({{ number_format((float) request('lat'), 4) }}, {{ number_format((float) request('lng'), 4) }})
                            @if(request('radius'))
                                within {{ request('radius') }} km
                            @endif
                        @endif
                    </span>
                </div>
            </form>

            <!-- Book Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @forelse($books as $book)
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col">
                        <div class="relative h-48 bg-gray-100 dark:bg-gray-900 flex items-center justify-center overflow-hidden">
                            @if($book->cover_image)
                                <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->title }}" class="h-full w-full object-cover">
                            @else
                                <span class="text-gray-400 text-sm">No Cover Image</span>
                            @endif

                            {{-- Distance Badge when Spatial Search is Active --}}
                            @if(isset($book->distance_km) && $book->distance_km !== null)
                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-bold bg-gray-900/90 text-emerald-300 border border-emerald-500/60 shadow">
                                    @if($book->distance_km < 1)
                                        📍 {{ round($book->distance_km * 1000) }} m away
                                    @else
                                        📍 {{ number_format($book->distance_km, 1) }} km away
                                    @endif
                                </span>
                            @endif
                        </div>

                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <div class="flex justify-between items-start gap-2">
                                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 line-clamp-1">{{ $book->title }}</h3>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full shrink-0 
                                        {{ $book->status === 'available' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : '' }}
                                        {{ $book->status === 'requested' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200' : '' }}
                                        {{ $book->status === 'borrowed' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : '' }}
                                        {{ $book->status === 'unavailable' ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' : '' }}">
                                        {{ ucfirst($book->status) }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-400">by {{ $book->author }}</p>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                    📍 {{ $book->location_name ?? 'Location unspecified' }}
                                    @if($book->latitude && $book->longitude)
                                        <span class="text-emerald-500 font-semibold ml-1">(GPS Pinned)</span>
                                    @endif
                                </p>
                            </div>

                            <div class="pt-4 border-t dark:border-gray-700 flex justify-between items-center text-xs">
                                <span class="text-gray-500 dark:text-gray-400">Owner: {{ $book->owner->name }}</span>
                                <a href="{{ route('books.show', $book) }}" class="text-indigo-600 dark:text-indigo-400 font-semibold hover:underline">View Details →</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-3 text-center py-12 text-gray-500 dark:text-gray-400">
                        No books matched your search or distance radius. Try expanding the radius or clicking Reset.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $books->links() }}
            </div>
        </div>
    </div>

    <script>
        function locateNearbyBooks() {
            const status = document.getElementById('nearby-status');
            if (!navigator.geolocation) {
                status.textContent = 'Geolocation is not supported by your browser.';
                return;
            }

            status.textContent = 'Acquiring your GPS coordinates...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById('filter-lat').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('filter-lng').value = pos.coords.longitude.toFixed(7);
                    document.getElementById('catalogue-filter-form').submit();
                },
                () => {
                    status.textContent = 'Location permission denied. Enter Latitude/Longitude manually and click Filter.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }
    </script>
</x-app-layout>