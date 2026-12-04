<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Add New Book for Sharing') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900 dark:text-gray-100">
                
                {{-- High-Contrast Verified Badge Banner --}}
                <div class="mb-6 p-4 bg-emerald-950/80 border border-emerald-500 rounded-lg text-sm font-semibold flex items-center gap-3" style="background-color: rgba(6, 78, 59, 0.4); border-color: #10b981;">
                    <svg class="w-5 h-5 text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20" style="color: #34d399;">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-emerald-200" style="color: #a7f3d0 !important;">
                        Identity Verified (e-KYC) — You have permission to publish book listings.
                    </span>
                </div>

                <form method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Title -->
                    <div>
                        <x-input-label for="title" :value="__('Book Title')" />
                        <x-text-input id="title" class="block mt-1 w-full" type="text" name="title" :value="old('title')" required placeholder="e.g. Clean Code" />
                        <x-input-error class="mt-2" :messages="$errors->get('title')" />
                    </div>

                    <!-- Author -->
                    <div>
                        <x-input-label for="author" :value="__('Author')" />
                        <x-text-input id="author" class="block mt-1 w-full" type="text" name="author" :value="old('author')" required placeholder="e.g. Robert C. Martin" />
                        <x-input-error class="mt-2" :messages="$errors->get('author')" />
                    </div>

                    <!-- ISBN -->
                    <div>
                        <x-input-label for="isbn" :value="__('ISBN (Optional)')" />
                        <x-text-input id="isbn" class="block mt-1 w-full" type="text" name="isbn" :value="old('isbn')" placeholder="e.g. 9780132350884" />
                        <x-input-error class="mt-2" :messages="$errors->get('isbn')" />
                    </div>

                    <!-- Condition -->
                    <div>
                        <x-input-label for="condition" :value="__('Book Condition')" />
                        <select id="condition" name="condition" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            <option value="new" {{ old('condition') == 'new' ? 'selected' : '' }}>New</option>
                            <option value="like_new" {{ old('condition') == 'like_new' ? 'selected' : '' }}>Like New</option>
                            <option value="good" {{ old('condition', 'good') == 'good' ? 'selected' : '' }}>Good</option>
                            <option value="fair" {{ old('condition') == 'fair' ? 'selected' : '' }}>Fair</option>
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('condition')" />
                    </div>

                    <!-- Pickup Location -->
                    <div>
                        <x-input-label for="location_name" :value="__('Pickup Location / Area')" />
                        <x-text-input id="location_name" class="block mt-1 w-full" type="text" name="location_name" :value="old('location_name')" placeholder="e.g. Larkin Sentral, Johor Bahru / Melaka Sentral" />
                        <x-input-error class="mt-2" :messages="$errors->get('location_name')" />
                    </div>

                    <!-- Geofence Pickup GPS Coordinates -->
                    <div class="p-4 bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-lg space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    Pickup Geofence Coordinates (200m Handoff Radius)
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Pin your GPS location so borrowers must be within 200 meters during physical handoff verification.
                                </p>
                            </div>
                            <button type="button" onclick="captureGps()" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-md shadow-sm transition">
                                📍 Pin Current GPS Coordinates
                            </button>
                        </div>

                        <p id="gps-status" class="text-xs font-medium text-indigo-600 dark:text-indigo-400"></p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="latitude" :value="__('Latitude')" />
                                <x-text-input id="latitude" class="block mt-1 w-full text-sm" type="number" step="any" name="latitude" :value="old('latitude')" placeholder="e.g. 1.4926590" />
                                <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                            </div>
                            <div>
                                <x-input-label for="longitude" :value="__('Longitude')" />
                                <x-text-input id="longitude" class="block mt-1 w-full text-sm" type="number" step="any" name="longitude" :value="old('longitude')" placeholder="e.g. 103.7413590" />
                                <x-input-error class="mt-2" :messages="$errors->get('longitude')" />
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <x-input-label for="description" :value="__('Description / Summary')" />
                        <textarea id="description" name="description" rows="3" class="block mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" placeholder="Mention book condition and pickup details...">{{ old('description') }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('description')" />
                    </div>

                    <!-- Cover Image -->
                    <div>
                        <x-input-label for="cover_image" :value="__('Book Cover Image')" />
                        <input id="cover_image" name="cover_image" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 border border-gray-300 dark:border-gray-700 rounded-md cursor-pointer bg-gray-50 dark:bg-gray-900 dark:text-gray-300 p-2" />
                        <x-input-error class="mt-2" :messages="$errors->get('cover_image')" />
                    </div>

                    <div class="flex items-center gap-4">
                        <x-primary-button>
                            {{ __('Save Book Listing') }}
                        </x-primary-button>
                        <a href="{{ route('books.index') }}" class="text-sm text-gray-600 dark:text-gray-400 hover:underline">Cancel</a>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        function captureGps() {
            const status = document.getElementById('gps-status');
            if (!navigator.geolocation) {
                status.textContent = 'Geolocation is not supported by your browser.';
                return;
            }

            status.textContent = 'Fetching high-accuracy GPS coordinates...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(7);
                    const lon = pos.coords.longitude.toFixed(7);
                    document.getElementById('latitude').value = lat;
                    document.getElementById('longitude').value = lon;
                    status.textContent = `✓ Coordinates pinned (${lat}, ${lon})`;
                },
                (err) => {
                    status.textContent = 'Unable to retrieve GPS location. Please allow location permissions or enter coordinates manually.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }
    </script>
</x-app-layout>