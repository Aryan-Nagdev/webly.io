<?php

namespace App\Http\Controllers;

use App\Models\PublishedSite;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $businesses = $request->user()
            ->businesses()
            ->withCount(['files', 'sections'])
            ->latest()
            ->get();

        $exampleSites = PublishedSite::with('business')
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('dashboard.index', compact('businesses', 'exampleSites'));
    }
}
