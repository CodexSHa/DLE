<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LocationController extends Controller
{
    protected string $configFile = 'admin_locations.json';

    protected function loadLocationData(): array
    {
        if (!Storage::disk('local')->exists($this->configFile)) {
            $default = [
                'default_radius_meters' => 200,
                'hubs' => [
                    [
                        'name'      => 'UiTM Jasin Main Library Lobby',
                        'latitude'  => 2.2214000,
                        'longitude' => 102.4531000,
                        'radius'    => 200,
                    ],
                    [
                        'name'      => 'Merlimau Community Reading Point',
                        'latitude'  => 2.1449000,
                        'longitude' => 102.4275000,
                        'radius'    => 200,
                    ],
                ],
            ];
            Storage::disk('local')->put($this->configFile, json_encode($default, JSON_PRETTY_PRINT));
            return $default;
        }

        return json_decode(Storage::disk('local')->get($this->configFile), true) ?? ['default_radius_meters' => 200, 'hubs' => []];
    }

    public function index()
    {
        $locationData = $this->loadLocationData();
        $hubs = $locationData['hubs'] ?? [];
        $books = Book::with('owner')->latest()->paginate(12);

        return view('admin.locations.index', compact('hubs', 'books'));
    }

    public function storeHub(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:120'],
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius'    => ['required', 'integer', 'min:20', 'max:5000'],
        ]);

        $data = $this->loadLocationData();
        $data['hubs'][] = [
            'name'      => $validated['name'],
            'latitude'  => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'radius'    => (int) $validated['radius'],
        ];

        Storage::disk('local')->put($this->configFile, json_encode($data, JSON_PRETTY_PRINT));

        return back()->with('success', "Safe pickup hub \"{$validated['name']}\" added.");
    }

    public function destroyHub(int $index): RedirectResponse
    {
        $data = $this->loadLocationData();
        if (isset($data['hubs'][$index])) {
            array_splice($data['hubs'], $index, 1);
            Storage::disk('local')->put($this->configFile, json_encode($data, JSON_PRETTY_PRINT));
        }

        return back()->with('success', 'Safe pickup hub removed.');
    }

    public function updateBookLocation(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'location_name' => ['required', 'string', 'max:150'],
            'latitude'      => ['required', 'numeric', 'between:-90,90'],
            'longitude'     => ['required', 'numeric', 'between:-180,180'],
        ]);

        $book->update($validated);

        return back()->with('success', "Updated pickup coordinates for \"{$book->title}\".");
    }
}