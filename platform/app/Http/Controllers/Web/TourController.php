<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use Inertia\Inertia;

class TourController extends Controller
{
    public function index()
    {
        $tours = Tour::where('status', 'published')
            ->latest()
            ->paginate(12)
            ->through(fn (Tour $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'slug' => $t->slug,
                'summary' => $t->summary,
                'price' => $t->discount_price ?? $t->base_price,
                'currency' => $t->currency,
                'duration_days' => $t->duration_days,
                'images' => $t->images,
                'rating' => $t->rating,
            ]);

        return Inertia::render('Tours/Index', ['tours' => $tours]);
    }

    public function show(string $slug)
    {
        $tour = Tour::with(['itineraries', 'departures', 'addons', 'destinations'])
            ->where('slug', $slug)->where('status', 'published')->firstOrFail();

        return Inertia::render('Tours/Show', ['tour' => $tour]);
    }
}
