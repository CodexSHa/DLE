<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

    
            <title>Book Sharing System</title>

            <!-- Fonts -->
             <link rel="preconnect" href="https://fonts.bunny.net">
             <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

            <!-- Tailwind CSS & Vite Scripts -->
             @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
             <body class="antialiased font-sans bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-gray-100 min-h-screen flex flex-col justify-between">

             <!-- Header / Navigation Bar -->
              <header class="w-full max-w-7xl mx-auto px-6 py-6 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <x-application-logo class="w-8 h-8 fill-current text-indigo-600 dark:text-indigo-400" />
                    <span class="text-xl font-bold tracking-tight">BookShare</span>
        </div>

        <nav class="flex items-center gap-4">
            @if (Route::has('login'))
            @auth 
            @if (Auth::user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                Admin Dashboard
            </a>
            @else

            <a href="{{ url('/dashboard') }}" class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                Dashboard
        </a>
@endif
        @else 

        <a href="{{ route('login') }}" class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
            Log in</a>

            @if (Route::has('register'))
            <a href="{{ route('register') }}" class="px-4 py-2 rounded-md bg-indigo-600 text-white font-semibold text-sm hover:bg-indigo-500 transition">
                Register
        </a>

        @endif
        @endauth
        @endif
        </nav>
</header>

<!-- Main Hero Section --> 
 <main class="max-w-7xl mx-auto px-6 py-16 text-center">
    <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight text-gray-900 dark:text-white mb-6">
        Share Physical Books in Your Community
</h1>
<p class="text-lg text-gray-600 dark:text-gray-300 max-w-2xl mx-auto mb-8">
    Discover available physical books, borrow from local members, and share your personal bookshelf with ease.
</p>

<div class="flex justify-center gap-4">
    @if (Route::has('login'))
    @auth
    @if (Auth::user()->isAdmin())
    <a href="{{ route('admin.dashboard') }}" class="px-6 py-3 rounded-lg bg-indigo-600 text-white font-semibold shadow-md hover:bg-indigo-500 transition">
        Go to Admin Dashboard
</a>
@else
        <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-lg bg-indigo-600 text-white font-semibold shadow-md hover:bg-indigo-500 transition">
            Go to Dashboard
      </a>
@endif
        @else
        <a href="{{ route('register') }}" class="px-6 py-3 rounded-lg bg-indigo-600 text-white font-semibold shadow-md hover:bg-indigo-500 transition">
        Get Started
        </a>

    <a href="{{ route('login') }}" class="px-6 py-3 rounded-lg bg-gray-200 dark:bg-gray-800 text-gray-800 dark:text-gray-200 font-semibold hover:bg-gray-300 dark:hover:bg-gray-700 transition">
        Sign In </a>
    @endauth
    @endif
    </div>
    </main>

        <!-- Footer -->
        <footer class="py-6 text-center text-sm text-gray-500 border-t border-gray-200 dark:border-gray-800">
            &copy; {{ date('Y') }} Book Sharing System. Built with Laravel Breeze.
        </footer>
            </body>
</html>