<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HotelController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $lang = $request->header('Accept-Language', 'fr');
        if (!in_array($lang, ['en', 'fr'])) {
            $lang = 'fr';
        }

        $hotels = Hotel::all()->map(function ($hotel) use ($lang) {
            return [
                'id' => $hotel->id,
                'name' => $hotel->name,
                'description' => $lang === 'en' ? ($hotel->description_en ?? $hotel->description_fr) : $hotel->description_fr,
                'city' => $hotel->city,
                'country' => $hotel->country,
                'main_image_url' => $hotel->main_image_url,
                'category' => $hotel->category,
                'owner_id' => $hotel->user_id,
            ];
        });

        return response()->json($hotels);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'description_fr' => 'required|string',
            'city' => 'required|string',
            'country' => 'required|string',
            'main_image_url' => 'nullable|url',
            'category' => 'nullable|string',
        ]);

        $hotel = new Hotel($validated);
        $hotel->user_id = auth()->id();

        // Automatic Translation via DeepL
        if ($request->has('description_fr') && !$request->has('description_en')) {
            $hotel->description_en = $this->translateToEnglish($request->description_fr);
        }

        $hotel->save();

        return response()->json($hotel, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $hotel = Hotel::with('rooms')->findOrFail($id);
        return response()->json($hotel);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $hotel = Hotel::findOrFail($id);
        
        // Only owner or admin can update
        if ($hotel->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name' => 'string',
            'description_fr' => 'string',
            'city' => 'string',
            'country' => 'string',
            'main_image_url' => 'nullable|url',
            'category' => 'nullable|string',
        ]);

        $hotel->update($validated);

        if ($request->has('description_fr')) {
            $hotel->description_en = $this->translateToEnglish($request->description_fr);
            $hotel->save();
        }

        return response()->json($hotel);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $hotel = Hotel::findOrFail($id);
        
        if ($hotel->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $hotel->delete();
        return response()->json(['message' => 'Hotel deleted successfully']);
    }

    /**
     * Translate text to English using DeepL API.
     */
    private function translateToEnglish($text)
    {
        $apiKey = env('DEEPL_API_KEY');
        if (!$apiKey) {
            Log::warning('DeepL API Key missing. Skipping translation.');
            return null;
        }

        try {
            $response = Http::asForm()->post('https://api-free.deepl.com/v2/translate', [
                'auth_key' => $apiKey,
                'text' => $text,
                'target_lang' => 'EN',
                'source_lang' => 'FR',
            ]);

            if ($response->successful()) {
                return $response->json()['translations'][0]['text'] ?? null;
            }
        } catch (\Exception $e) {
            Log::error('DeepL Translation failed: ' . $e->getMessage());
        }

        return null;
    }
}
