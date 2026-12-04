<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // Display all books with keyword search & spatial radius filtering
    public function index(Request $request)
    {
        $query = Book::with('owner')->select('books.*');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('location_name', 'like', "%{$search}%");
            });
        }

        $hasCoordinates = $request->filled('lat')
            && $request->filled('lng')
            && is_numeric($request->input('lat'))
            && is_numeric($request->input('lng'));

        if ($hasCoordinates) {
            $lat = (float) $request->input('lat');
            $lng = (float) $request->input('lng');

            // Clamp acos input to [-1, 1] to prevent MySQL floating-point precision errors on identical coordinates
            $haversine = "(6371 * acos(LEAST(1.0, GREATEST(-1.0, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))))";

            $query->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat]);

            if ($request->filled('radius') && is_numeric($request->input('radius'))) {
                $radius = (float) $request->input('radius');
                $query->whereNotNull('latitude')
                      ->whereNotNull('longitude')
                      ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radius]);
            }

            $query->orderByRaw('distance_km IS NULL ASC, distance_km ASC');
        } else {
            $query->latest();
        }

        $books = $query->paginate(9)->withQueryString();

        return view('books.index', compact('books', 'hasCoordinates'));
    }

    // Show form to create a new book listing
    public function create()
    {
        return view('books.create');
    }

    // Store a new book listing
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'author'        => ['required', 'string', 'max:255'],
            'isbn'          => ['nullable', 'string', 'max:50'],
            'description'   => ['nullable', 'string'],
            'condition'     => ['required', 'in:new,like_new,good,fair'],
            'cover_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude'      => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')->store('book-covers', 'public');
        }

        $validated['user_id'] = Auth::id();
        $validated['status'] = 'available';

        Book::create($validated);

        return redirect()->route('books.index')->with('success', 'Book listed successfully!');
    }

    // Show individual book details
    public function show(Book $book)
    {
        return view('books.show', compact('book'));
    }

    // Show form to edit an existing book
    public function edit(Book $book)
    {
        if ($book->user_id !== Auth::id()) {
            abort(403);
        }
        return view('books.edit', compact('book'));
    }

    // Update book listing
    public function update(Request $request, Book $book)
    {
        if ($book->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'author'        => ['required', 'string', 'max:255'],
            'isbn'          => ['nullable', 'string', 'max:50'],
            'description'   => ['nullable', 'string'],
            'condition'     => ['required', 'in:new,like_new,good,fair'],
            'cover_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude'      => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'numeric', 'between:-180,180'],
            'status'        => ['required', 'in:available,requested,borrowed,unavailable'],
        ]);

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $validated['cover_image'] = $request->file('cover_image')->store('book-covers', 'public');
        }

        $book->update($validated);

        return redirect()->route('books.show', $book)->with('success', 'Book updated successfully!');
    }

    // Delete a book listing
    public function destroy(Book $book)
    {
        if ($book->user_id !== Auth::id()) {
            abort(403);
        }

        $hasActiveRequests = $book->requests()
            ->whereIn('status', ['pending', 'approved', 'borrowed'])
            ->exists();

        if ($hasActiveRequests || in_array($book->status, ['requested', 'borrowed'], true)) {
            return back()->with('error', 'Cannot delete a book that has an active or pending borrow request.');
        }

        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $book->delete();

        return redirect()->route('books.index')->with('success', 'Book listing deleted.');
    }
}