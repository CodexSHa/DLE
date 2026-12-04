<?php

namespace App\Http\Controllers;

use App\Services\AiAssistantService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function ask(Request $request, AiAssistantService $aiService)
    {
        $validated = $request->validate([
            'prompt'        =>  ['required', 'string', 'max:500'],
            'force_fallback'=>  ['nullable', 'boolean'],
        ]);

        $result = $aiService->ask(
            $validated['prompt'],
            (bool) ($validated['force_fallback'] ?? false)
        );

        return response()->json($result);
    }
}