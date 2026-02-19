<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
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

        $faqs = Faq::all()->map(function ($faq) use ($lang) {
            return [
                'id' => $faq->id,
                'question' => $lang === 'en' ? ($faq->question_en ?? $faq->question_fr) : $faq->question_fr,
                'answer' => $lang === 'en' ? ($faq->answer_en ?? $faq->answer_fr) : $faq->answer_fr,
            ];
        });

        return response()->json($faqs);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'question_fr' => 'required|string',
            'question_en' => 'nullable|string',
            'answer_fr' => 'required|string',
            'answer_en' => 'nullable|string',
        ]);

        $faq = Faq::create($validated);
        return response()->json($faq, 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $faq = Faq::findOrFail($id);
        $validated = $request->validate([
            'question_fr' => 'string',
            'question_en' => 'nullable|string',
            'answer_fr' => 'string',
            'answer_en' => 'nullable|string',
        ]);

        $faq->update($validated);
        return response()->json($faq);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();
        return response()->json(['message' => 'FAQ deleted successfully']);
    }
}
