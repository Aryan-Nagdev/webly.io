<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\PublishService;
use Illuminate\Http\Request;

class PublishController extends Controller
{
    public function store(Request $request, Business $business, PublishService $publisher)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        try {
            $published = $publisher->publish($business->fresh(['sections', 'photos']));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Website published at '.$published->public_url);
    }
}
