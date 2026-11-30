<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GeminiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessResource;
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
            return $this->geminiError($e);
        }

        $business = $business->fresh(['files', 'sections']);
        $failures = count($business->collection_errors ?? []);
        $message = 'Information collection finished.';
        if ($failures > 0) {
            $message .= ' '.$failures.' source(s) could not be read; those failures are listed in collection_errors.';
        }

        return (new BusinessResource($business))->additional(['message' => $message]);
    }

    public function generate(Request $request, Business $business, WebsiteGenerator $generator)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        set_time_limit(180);

        if (! $business->collected_information) {
            return response()->json([
                'message' => 'Collect business information before generating a website.',
            ], 422);
        }

        try {
            $generator->generate(
                $business->fresh(['files', 'sections', 'photos']),
                $request->boolean('use_verified_only')
            );
        } catch (GeminiException $e) {
            return $this->geminiError($e);
        }

        $business = $business->fresh(['files', 'sections']);
        $message = $business->status === 'needs_input'
            ? 'Gemini needs a few verified details before it can finish the website. Nothing was guessed.'
            : 'Website generated. Review sections, then edit or publish.';

        return (new BusinessResource($business))->additional(['message' => $message]);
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
            return $this->geminiError($e);
        }

        $business = $business->fresh(['files', 'sections']);
        $message = $business->status === 'needs_input'
            ? 'Some details are still missing. Answer the remaining questions or add source files.'
            : 'Website generated from your verified answers.';

        return (new BusinessResource($business))->additional(['message' => $message]);
    }

    protected function geminiError(GeminiException $e)
    {
        return response()->json([
            'message' => $e->getMessage(),
            'existing_data_preserved' => true,
        ], 503);
    }
}
