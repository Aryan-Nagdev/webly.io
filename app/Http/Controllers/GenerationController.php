<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Services\InformationCollector;
use App\Services\WebsiteGenerator;
use Illuminate\Http\Request;

class GenerationController extends Controller
{
    public function collect(Request $request, Business $business, InformationCollector $collector)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        set_time_limit(180);

        try {
            $collector->collect($business);
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        $failures = count($business->fresh()->collection_errors ?? []);
        $message = 'Information collection finished.';
        if ($failures > 0) {
            $message .= ' '.$failures.' source(s) could not be read; those failures are listed below.';
        }

        return redirect()->route('businesses.show', $business)->with('status', $message);
    }

    public function generate(Request $request, Business $business, WebsiteGenerator $generator)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        set_time_limit(180);

        if (! $business->collected_information) {
            return back()->with('error', 'Collect business information before generating a website.');
        }

        try {
            $generator->generate(
                $business->fresh(['files', 'sections', 'photos']),
                $request->boolean('use_verified_only')
            );
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        $business->refresh();

        if ($business->status === 'needs_input') {
            return redirect()->route('businesses.show', $business)
                ->with('status', 'Gemini needs a few verified details before it can finish the website. Nothing was guessed.');
        }

        return redirect()->route('editor.show', $business)
            ->with('status', 'Website generated. Review the live preview, then edit or publish.');
    }

    public function answer(Request $request, Business $business, WebsiteGenerator $generator)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        set_time_limit(180);

        $data = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'string', 'max:500'],
        ]);

        $answers = array_filter(
            array_map(fn ($value) => is_string($value) ? trim($value) : '', $data['answers']),
            fn ($value) => $value !== ''
        );

        $business->update([
            'answers' => array_merge($business->answers ?? [], $answers),
        ]);

        try {
            $generator->generate($business->fresh(['files', 'sections', 'photos']));
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        $business->refresh();
        if ($business->status === 'needs_input') {
            return redirect()->route('businesses.show', $business)
                ->with('status', 'Some details are still missing. Answer the remaining questions or add source files.');
        }

        return redirect()->route('editor.show', $business)
            ->with('status', 'Website generated from your verified answers.');
    }
}
