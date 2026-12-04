<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Edit Book Listing') }}: {{ $book->title }}
            </h2>
            <a href="{{ route('books.show', $book) }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-semibold rounded-md shadow-sm">
                ← Back to Book
            </a>
        </div>
    </x-slot>

    {{-- Leaflet.js CSS (No API Key Required) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">

                <form method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Title -->
                        <div>
                            <x-input-label for="title" :value="__('Book Title')" />
                            <x-text-input id="title" class="block mt-1 w-full" type="text" name="title" :value="old('title', $book->title)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('title')" />
                        </div>

                        <!-- Author -->
                        <div>
                            <x-input-label for="author" :value="__('Author')" />
                            <x-text-input id="author" class="block mt-1 w-full" type="text" name="author" :value="old('author', $book->author)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('author')" />
                        </div>

                        <!-- ISBN -->
                        <div>
                            <x-input-label for="isbn" :value="__('ISBN (Optional)')" />
                            <x-text-input id="isbn" class="block mt-1 w-full" type="text" name="isbn" :value="old('isbn', $book->isbn)" />
                            <x-input-error class="mt-2" :messages="$errors->get('isbn')" />
                        </div>

                        <!-- Condition -->
                        <div>
                            <x-input-label for="condition" :value="__('Book Condition')" />
                            <select id="condition" name="condition" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                <option value="new" {{ old('condition', $book->condition) == 'new' ? 'selected' : '' }}>New</option>
                                <option value="like_new" {{ old('condition', $book->condition) == 'like_new' ? 'selected' : '' }}>Like New</option>
                                <option value="good" {{ old('condition', $book->condition) == 'good' ? 'selected' : '' }}>Good</option>
                                <option value="fair" {{ old('condition', $book->condition) == 'fair' ? 'selected' : '' }}>Fair</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('condition')" />
                        </div>

                        <!-- Pickup Location Label -->
                        <div>
                            <x-input-label for="location_name" :value="__('Pickup Location / Area')" />
                            <x-text-input id="location_name" class="block mt-1 w-full" type="text" name="location_name" :value="old('location_name', $book->location_name)" placeholder="e.g. Larkin Sentral, Johor Bahru" />
                            <x-input-error class="mt-2" :messages="$errors->get('location_name')" />
                        </div>

                        <!-- Availability Status -->
                        <div>
                            <x-input-label for="status" :value="__('Availability Status')" />
                            <select id="status" name="status" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                                <option value="available" {{ old('status', $book->status) == 'available' ? 'selected' : '' }}>Available</option>
                                <option value="requested" {{ old('status', $book->status) == 'requested' ? 'selected' : '' }}>Requested</option>
                                <option value="borrowed" {{ old('status', $book->status) == 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                                <option value="unavailable" {{ old('status', $book->status) == 'unavailable' ? 'selected' : '' }}>Unavailable</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('status')" />
                        </div>
                    </div>

                    <!-- Interactive Geofence Pin Editor -->
                    <div class="p-4 bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-lg space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    🗺️ Interactive Pickup Geofence Pin (200m Radius)
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Click anywhere on the map, drag the marker, or use your device GPS to update the exact meetup point.
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button" onclick="captureCurrentGps()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                                    📍 Pin My Current GPS
                                </button>
                                <button type="button" onclick="clearCoordinates()" class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-gray-200 text-xs font-semibold rounded-md transition">
                                    Clear Pin
                                </button>
                            </div>
                        </div>

                        <p id="gps-status" class="text-xs font-medium text-indigo-400">
                            @if($book->latitude && $book->longitude)
                                ✓ Active pickup geofence pinned at ({{ number_format((float) $book->latitude, 7) }}, {{ number_format((float) $book->longitude, 7) }})
                            @else
                                ⚠ No GPS coordinates set yet. Click on the map below or click "Pin My Current GPS".
                            @endif
                        </p>

                        {{-- Explicit height ensures Leaflet renders cleanly without rebuilding Vite CSS --}}
                        <div id="edit-geofence-map" style="height: 320px; width: 100%;" class="rounded-lg border border-gray-300 dark:border-gray-700 relative z-0"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="latitude" :value="__('Latitude')" />
                                <x-text-input id="latitude" class="block mt-1 w-full text-sm font-mono" type="number" step="any" name="latitude" :value="old('latitude', $book->latitude)" placeholder="e.g. 2.2743390" />
                                <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                            </div>
                            <div>
                                <x-input-label for="longitude" :value="__('Longitude')" />
                                <x-text-input id="longitude" class="block mt-1 w-full text-sm font-mono" type="number" step="any" name="longitude" :value="old('longitude', $book->longitude)" placeholder="e.g. 102.4448550" />
                                <x-input-error class="mt-2" :messages="$errors->get('longitude')" />
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <x-input-label for="description" :value="__('Description / Summary')" />
                        <textarea id="description" name="description" rows="3" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">{{ old('description', $book->description) }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('description')" />
                    </div>

                    <!-- Cover Image -->
                    <div>
                        <x-input-label for="cover_image" :value="__('Update Book Cover Image (Optional)')" />
                        @if($book->cover_image)
                            <div class="mt-2 mb-3 flex items-center gap-4">
                                <img src="{{ asset('storage/' . $book->cover_image) }}" alt="{{ $book->title }}" class="h-20 w-16 object-cover rounded border border-gray-600">
                                <span class="text-xs text-gray-400">Current cover image will be kept unless you choose a new file.</span>
                            </div>
                        @endif
                        <input id="cover_image" name="cover_image" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 border border-gray-300 dark:border-gray-700 rounded-md cursor-pointer bg-gray-50 dark:bg-gray-900 dark:text-gray-300 p-2" />
                        <x-input-error class="mt-2" :messages="$errors->get('cover_image')" />
                    </div>

                    <div class="flex items-center gap-4 pt-2">
                        <x-primary-button>
                            {{ __('Save Changes') }}
                        </x-primary-button>
                        <a href="{{ route('books.show', $book) }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">Cancel</a>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const statusEl = document.getElementById('gps-status');

        const initialLat = parseFloat(latInput.value);
        const initialLng = parseFloat(lngInput.value);
        const hasInitialCoords = !isNaN(initialLat) && !isNaN(initialLng);

        // Center on existing pin, or default to Melaka/Johor region if unpinned
        const defaultCenter = hasInitialCoords ? [initialLat, initialLng] : [2.2266, 102.4531];
        const defaultZoom = hasInitialCoords ? 16 : 12;

        const map = L.map('edit-geofence-map').setView(defaultCenter, defaultZoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        setTimeout(() => map.invalidateSize(), 200);

        let marker = null;
        let circle = null;

        function setPin(lat, lng, panTo = false) {
            const fixedLat = parseFloat(lat.toFixed(7));
            const fixedLng = parseFloat(lng.toFixed(7));

            latInput.value = fixedLat;
            lngInput.value = fixedLng;

            if (!marker) {
                marker = L.marker([fixedLat, fixedLng], { draggable: true }).addTo(map);
                marker.on('dragend', function (e) {
                    const pos = e.target.getLatLng();
                    setPin(pos.lat, pos.lng, false);
                });
            } else {
                marker.setLatLng([fixedLat, fixedLng]);
            }

            if (!circle) {
                circle = L.circle([fixedLat, fixedLng], {
                    radius: 200,
                    color: '#10b981',
                    fillColor: '#10b981',
                    fillOpacity: 0.2,
                    weight: 2
                }).addTo(map);
            } else {
                circle.setLatLng([fixedLat, fixedLng]);
            }

            marker.bindPopup(`<strong>Pickup Center</strong><br>${fixedLat}, ${fixedLng}<br><em>Drag pin or click map to adjust</em>`).openPopup();

            if (panTo) {
                map.setView([fixedLat, fixedLng], 16);
            }

            statusEl.style.color = '#34d399';
            statusEl.textContent = `✓ Geofence center set to (${fixedLat}, ${fixedLng}) — remember to click Save Changes.`;
        }

        if (hasInitialCoords) {
            setPin(initialLat, initialLng, false);
        }

        // Click anywhere on the map to place or move the pickup pin
        map.on('click', function (e) {
            setPin(e.latlng.lat, e.latlng.lng, false);
        });

        // Two-way sync when typing coordinates manually
        function syncFromInputs() {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                setPin(lat, lng, true);
            }
        }

        latInput.addEventListener('change', syncFromInputs);
        lngInput.addEventListener('change', syncFromInputs);

        function captureCurrentGps() {
            if (!navigator.geolocation) {
                statusEl.textContent = 'Geolocation is not supported by your browser.';
                return;
            }

            statusEl.style.color = '#818cf8';
            statusEl.textContent = 'Acquiring high-accuracy GPS coordinates...';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    setPin(pos.coords.latitude, pos.coords.longitude, true);
                },
                () => {
                    statusEl.style.color = '#fbbf24';
                    statusEl.textContent = 'Location permission denied. Click directly on the map to drop a pin.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        function clearCoordinates() {
            latInput.value = '';
            lngInput.value = '';
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
            if (circle) {
                map.removeLayer(circle);
                circle = null;
            }
            statusEl.style.color = '#9ca3af';
            statusEl.textContent = 'Pin cleared. Click Save Changes to remove GPS coordinates from this listing.';
        }
    </script>
</x-app-layout>