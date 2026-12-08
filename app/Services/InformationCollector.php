<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\BusinessFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InformationCollector
{
    public function __construct(
        protected PdfExtractor $pdfs,
        protected LinkFetcher $links,
        protected GeminiService $gemini,
        protected WebSearchService $webSearch,
        protected StockImageService $stockImages,
    ) {}

    public function collect(Business $business): Business
    {
        $business->update(['status' => 'collecting', 'generation_error' => null]);

        $errors = [];
        $documents = [];
        $photos = [];

        foreach ($business->files as $file) {
            try {
                // Reuse already-extracted file metadata instead of repeating expensive AI calls
                if ($file->extraction_status === 'complete' && filled($file->extracted_text)) {
                    $result = $this->summaryFromExistingFile($file);
                } else {
                    $result = $this->processFile($file, $business);
                }
                if ($file->category === 'photo') {
                    $photos[] = $result;
                } else {
                    $documents[] = $result;
                }
            } catch (Throwable $e) {
                $file->update([
                    'extraction_status' => 'failed',
                    'extraction_error' => $e->getMessage(),
                ]);
                $errors[] = [
                    'type' => 'file',
                    'name' => $file->original_name,
                    'error' => $e->getMessage(),
                ];
            }
        }

        // Fetch all business URLs concurrently in parallel
        $fetchedLinks = $this->links->fetchMany($this->allLinks($business));
        foreach ($fetchedLinks as $fetched) {
            if (! ($fetched['ok'] ?? false)) {
                $errors[] = [
                    'type' => 'link',
                    'url' => $fetched['url'] ?? '',
                    'error' => $fetched['error'] ?? 'Could not fetch link.',
                ];
            }
        }

        $webSearch = $this->webSearch->searchBusiness($business, $fetchedLinks);

        $collected = [
            'provided' => [
                'name' => $business->name,
                'city' => $business->city,
                'selected_template' => $business->selected_template,
                'notes' => $business->notes,
                'social' => $business->socialLinks(),
                'extra_links' => $business->extra_links ?: [],
                'answers' => $business->answers ?: [],
            ],
            'documents' => $documents,
            'photos' => $photos,
            'fetched_links' => $fetchedLinks,
            'web_search' => $webSearch,
            'collected_at' => now()->toIso8601String(),
        ];

        $business->update([
            'collected_information' => $collected,
            'collection_errors' => $errors,
            'last_collected_at' => now(),
            'status' => 'collected',
        ]);

        if ($business->photos()->count() === 0) {
            $this->stockImages->autoPopulateVerifiedForBusiness($business->fresh(['files']), 5);
            foreach ($business->fresh(['files'])->photos as $verifiedPhoto) {
                $photos[] = [
                    'id' => $verifiedPhoto->id,
                    'name' => $verifiedPhoto->original_name,
                    'category' => 'photo',
                    'visual' => $verifiedPhoto->visualMetadata(),
                    'text' => $verifiedPhoto->extracted_text,
                    'is_relevant' => true,
                    'status' => 'complete',
                ];
            }
            $collected['photos'] = $photos;
            $business->update(['collected_information' => $collected]);
        }

        return $business->fresh(['files', 'sections']);
    }

    protected function summaryFromExistingFile(BusinessFile $file): array
    {
        $summary = [
            'id' => $file->id,
            'category' => $file->category,
            'name' => $file->original_name,
            'mime' => $file->mime,
            'is_relevant' => (bool) $file->is_relevant,
            'relevance_reason' => (string) ($file->relevance_reason ?? ''),
            'user_decision' => $file->user_decision,
            'status' => 'complete',
        ];

        if ($file->isImage()) {
            $meta = $file->visualMetadata();
            $summary['visual'] = $meta;
            $summary['text'] = $meta['description'] ?? ($meta['caption'] ?? '');
        } else {
            $summary['text'] = $file->extracted_text;
        }

        return $summary;
    }

    protected function buildBusinessContextString(Business $business): string
    {
        $tpl = $business->selectedTemplateConfig();
        $parts = array_filter([
            $business->name ? 'Business Name: ' . $business->name : null,
            $business->city ? 'City/Location: ' . $business->city : null,
            $tpl ? 'Selected Website Template/Category: ' . $tpl['name'] . ' (' . $tpl['category'] . ' - ' . $tpl['tagline'] . ')' : null,
            $business->notes ? 'Business Notes: ' . mb_substr($business->notes, 0, 800) : null,
        ]);

        return $parts ? implode("\n", $parts) : 'No prior business context provided yet.';
    }

    protected function processFile(BusinessFile $file, Business $business): array
    {
        $path = $file->absolutePath();
        $context = $this->buildBusinessContextString($business);
        $summary = [
            'id' => $file->id,
            'category' => $file->category,
            'name' => $file->original_name,
            'mime' => $file->mime,
        ];

        if ($file->isImage()) {
            $dimensions = @getimagesize($path);
            $localOrientation = 'landscape';
            if ($dimensions && ! empty($dimensions[0]) && ! empty($dimensions[1])) {
                $localOrientation = $dimensions[0] > $dimensions[1] ? 'landscape' : ($dimensions[1] > $dimensions[0] ? 'portrait' : 'square');
            }

            try {
                $instruction = <<<PROMPT
You are a senior website visual director analyzing an uploaded business photograph.
Target business context:
{$context}

Tasks:
1. Examine what the photo actually shows (rooms, food dishes, storefront, team, clinic equipment, event/NGO activity, clothing, construction work, etc.).
2. Generate a short, polished editorial website caption ("caption": 3 to 7 words). NEVER include any filename or file extension like .jpg, .jpeg, .png, or IMG_001.
3. Describe the visual content and visual quality ("description" & "quality": high|medium|low).
4. Transcribe any visible prices, dish names, signs, or text inside the image ("detected_text").
5. Recommend the single best website section placement ("recommended_section"): "home", "about", "rooms", "products", "services", "projects", "gallery", or "contact".
6. Check relevance against the target business context above: if the image clearly belongs to an unrelated business, industry, or wrong venue (for example, a luxury hotel facade uploaded for a bakery, or a car photo for a clinic), set "is_relevant": false and explain concisely in "relevance_reason". If it matches or business context is minimal, set "is_relevant": true.

Return JSON only:
{
  "caption": "",
  "description": "",
  "detected_text": "",
  "recommended_section": "home|about|rooms|products|services|projects|gallery|contact",
  "quality": "high|medium|low",
  "orientation": "{$localOrientation}",
  "is_relevant": true,
  "relevance_reason": ""
}
PROMPT;

                $rawText = $this->gemini->describeImage(
                    $path,
                    (string) $file->mime,
                    $instruction
                );

                try {
                    $metadata = $this->gemini->decodeJson($rawText);
                } catch (Throwable) {
                    $cleanedText = preg_replace('/\b[\w\-]+\.(?:jpe?g|png|webp|gif)\b/i', '', trim($rawText)) ?? trim($rawText);
                    $metadata = [
                        'caption' => '',
                        'description' => trim($cleanedText),
                        'detected_text' => '',
                        'recommended_section' => 'gallery',
                        'quality' => 'medium',
                        'orientation' => $localOrientation,
                        'is_relevant' => true,
                        'relevance_reason' => '',
                    ];
                }

                $isRelevant = array_key_exists('is_relevant', $metadata) ? (bool) $metadata['is_relevant'] : true;
                $reason = trim((string) ($metadata['relevance_reason'] ?? ''));
                $decision = in_array($file->user_decision, ['use', 'skip'], true)
                    ? $file->user_decision
                    : ($isRelevant ? 'auto' : 'pending');

                $encoded = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $file->update([
                    'extracted_text' => $encoded,
                    'extraction_status' => 'complete',
                    'extraction_error' => null,
                    'is_relevant' => $isRelevant,
                    'relevance_reason' => $reason !== '' ? $reason : null,
                    'user_decision' => $decision,
                ]);

                $summary['visual'] = $metadata;
                $summary['text'] = $metadata['description'] ?? ($metadata['caption'] ?? '');
                $summary['is_relevant'] = $isRelevant;
                $summary['relevance_reason'] = $reason;
                $summary['user_decision'] = $decision;
                $summary['status'] = 'complete';
            } catch (Throwable $e) {
                $defaultMeta = [
                    'caption' => '',
                    'description' => 'Visual photograph provided by business',
                    'detected_text' => '',
                    'recommended_section' => 'gallery',
                    'quality' => 'medium',
                    'orientation' => $localOrientation,
                    'is_relevant' => true,
                    'relevance_reason' => '',
                ];
                $file->update([
                    'extracted_text' => json_encode($defaultMeta),
                    'extraction_status' => 'complete',
                    'extraction_error' => 'AI vision analysis skipped: ' . $e->getMessage(),
                    'is_relevant' => true,
                    'user_decision' => in_array($file->user_decision, ['use', 'skip'], true) ? $file->user_decision : 'auto',
                ]);
                $summary['visual'] = $defaultMeta;
                $summary['text'] = $defaultMeta['description'];
                $summary['is_relevant'] = true;
                $summary['status'] = 'complete';
                $summary['error'] = $e->getMessage();
            }

            return $summary;
        }

        if (($file->mime === 'application/pdf') || str_ends_with(strtolower($file->original_name), '.pdf')) {
            $parsed = $this->pdfs->extract($path);
            $parsedText = $parsed['ok'] ? trim($parsed['text']) : '';
            $geminiRaw = '';
            $geminiError = null;

            $instruction = <<<PROMPT
You are analyzing an uploaded business PDF (menu, price list, brochure, catalogue, or company profile).
Target business context:
{$context}

Tasks:
1. Extract ALL real business facts: business name, address, phone, email, opening hours, policies, and highlights.
2. Extract ALL products, menu items, room categories, packages, or services along with exact prices and descriptions.
3. Never invent any fact not present in the PDF.
4. Check relevance to the target business context above: if the document belongs to a clearly unrelated business or industry, set "is_relevant": false and provide a clear explanation in "relevance_reason". If it relates to the business or context is minimal, set "is_relevant": true.

Return JSON only:
{
  "summary": "concise factual summary",
  "business_details": {"name": "", "phone": "", "email": "", "address": "", "hours": ""},
  "offerings": [{"name": "", "price": "", "description": "", "category": ""}],
  "additional_facts": ["..."],
  "is_relevant": true,
  "relevance_reason": ""
}
PROMPT;

            // Prefer multimodal describePdf so formatted tables, columns & scanned PDFs are accurately extracted
            try {
                $hint = $parsedText !== '' ? "\n\nText layer reference:\n" . mb_substr($parsedText, 0, 12000) : '';
                $geminiRaw = $this->gemini->describePdf($path, $instruction . $hint);
            } catch (Throwable $e) {
                $geminiError = $e->getMessage();
                if ($parsedText !== '') {
                    try {
                        $geminiRaw = $this->gemini->generateText(
                            $instruction . "\n\nDocument text contents:\n" . mb_substr($parsedText, 0, 15000)
                        );
                        $geminiError = null;
                    } catch (Throwable $e2) {
                        $geminiError = $e2->getMessage();
                    }
                }
            }

            $isRelevant = true;
            $reason = '';
            $formattedText = '';

            if (filled($geminiRaw)) {
                try {
                    $decoded = $this->gemini->decodeJson($geminiRaw);
                    $isRelevant = array_key_exists('is_relevant', $decoded) ? (bool) $decoded['is_relevant'] : true;
                    $reason = trim((string) ($decoded['relevance_reason'] ?? ''));

                    $lines = [];
                    if (! empty($decoded['summary'])) {
                        $lines[] = 'Summary: ' . $decoded['summary'];
                    }
                    if (! empty($decoded['business_details']) && is_array($decoded['business_details'])) {
                        $details = array_filter($decoded['business_details']);
                        if ($details) {
                            $lines[] = 'Details: ' . collect($details)->map(fn ($v, $k) => ucfirst($k) . ': ' . (is_array($v) ? implode(', ', $v) : $v))->implode(' | ');
                        }
                    }
                    if (! empty($decoded['offerings']) && is_array($decoded['offerings'])) {
                        $lines[] = 'Extracted Offerings / Menu / Services:';
                        foreach ($decoded['offerings'] as $off) {
                            if (! is_array($off)) continue;
                            $line = '- ' . ($off['name'] ?? 'Item');
                            if (! empty($off['price'])) $line .= ' [' . $off['price'] . ']';
                            if (! empty($off['description'])) $line .= ': ' . $off['description'];
                            $lines[] = $line;
                        }
                    }
                    if (! empty($decoded['additional_facts']) && is_array($decoded['additional_facts'])) {
                        $lines[] = 'Additional Facts: ' . implode('; ', array_filter($decoded['additional_facts']));
                    }
                    $formattedText = implode("\n", $lines) ?: trim($geminiRaw);
                } catch (Throwable) {
                    $formattedText = trim($geminiRaw);
                }

                $combinedText = "[Document: {$file->original_name} (AI Extracted)]\n" . $formattedText;
                if ($parsedText !== '') {
                    $combinedText .= "\n\n[Raw Document Text]\n" . mb_substr($parsedText, 0, 10000);
                }

                $decision = $file->user_decision === 'skip' ? 'skip' : 'auto';

                $file->update([
                    'extracted_text' => mb_substr($combinedText, 0, 25000),
                    'extraction_status' => 'complete',
                    'extraction_error' => null,
                    'is_relevant' => true,
                    'relevance_reason' => $reason !== '' ? $reason : null,
                    'user_decision' => $decision,
                ]);
                $summary['text'] = $file->extracted_text;
                $summary['is_relevant'] = $isRelevant;
                $summary['relevance_reason'] = $reason;
                $summary['user_decision'] = $decision;
                $summary['status'] = 'complete';
                $summary['source'] = 'gemini_multimodal';
            } elseif ($parsedText !== '') {
                $fallbackText = "[Document: {$file->original_name} (PDF Text Parser)]\n" . $parsedText;
                $file->update([
                    'extracted_text' => mb_substr($fallbackText, 0, 20000),
                    'extraction_status' => 'complete',
                    'extraction_error' => $geminiError ? "AI extraction skipped ({$geminiError}); used local PDF parser." : null,
                    'is_relevant' => true,
                    'user_decision' => in_array($file->user_decision, ['use', 'skip'], true) ? $file->user_decision : 'auto',
                ]);
                $summary['text'] = $file->extracted_text;
                $summary['is_relevant'] = true;
                $summary['status'] = 'complete';
                $summary['source'] = 'pdfparser_backup';
            } else {
                $file->update([
                    'extracted_text' => null,
                    'extraction_status' => 'failed',
                    'extraction_error' => $geminiError ?: ($parsed['error'] ?: 'No extractable text or visual content found in PDF.'),
                ]);
                $summary['text'] = '';
                $summary['status'] = 'failed';
                $summary['error'] = $file->extraction_error;
            }

            return $summary;
        }

        if (in_array($file->mime, ['text/plain', 'text/csv'], true) || preg_match('/\.(txt|csv)$/i', $file->original_name)) {
            $text = Storage::disk($file->disk)->get($file->path);
            $file->update([
                'extracted_text' => mb_substr((string) $text, 0, 20000),
                'extraction_status' => 'complete',
                'extraction_error' => null,
                'is_relevant' => true,
            ]);
            $summary['text'] = $file->extracted_text;
            $summary['is_relevant'] = true;
            $summary['status'] = 'complete';

            return $summary;
        }

        $file->update([
            'extraction_status' => 'skipped',
            'extraction_error' => 'No text extractor is available for this file type.',
        ]);
        $summary['text'] = '';
        $summary['status'] = 'skipped';
        $summary['error'] = 'No text extractor is available for this file type.';

        return $summary;
    }

    protected function allLinks(Business $business): array
    {
        $links = $business->socialLinks();
        foreach ($business->extra_links ?: [] as $index => $url) {
            if (is_string($url) && trim($url) !== '') {
                $links['Extra link '.($index + 1)] = trim($url);
            }
        }

        return $links;
    }
}
