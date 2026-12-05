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

    public function generate(Request $request, Business $business, WebsiteGenerator $generator, InformationCollector $collector)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        set_time_limit(180);

        try {
            if (! $business->collected_information) {
                $collector->collect($business);
                $business->refresh();
            }

            $generator->generate(
                $business->fresh(['files', 'sections', 'photos']),
                true
            );
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        $business->refresh();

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
            $generator->generate($business->fresh(['files', 'sections', 'photos']), true);
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        $business->refresh();

        return redirect()->route('editor.show', $business)
            ->with('status', 'Website generated. Review the live preview, then edit or publish.');
    }
}
