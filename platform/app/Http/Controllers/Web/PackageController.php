<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PackageController extends Controller
{
    /** Hajj / Umrah / Ziyarah listing, optionally filtered by ?type=. */
    public function index(Request $request)
    {
        $type = $request->query('type');
        abort_if($type && ! in_array($type, Package::TYPES, true), 404);

        $packages = Package::where('status', 'published')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(12)
            ->through(fn (Package $p) => [
                'id' => $p->id,
                'type' => $p->type,
                'title' => $p->title,
                'slug' => $p->slug,
                'price' => $p->base_price,
                'currency' => $p->currency,
                'duration_days' => $p->duration_days,
                'hotel_makkah' => $p->hotel_makkah,
                'hotel_madinah' => $p->hotel_madinah,
                'images' => $p->images,
                'rating' => $p->rating,
            ]);

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'type' => $type,
            'types' => Package::TYPES,
        ]);
    }

    public function show(string $slug)
    {
        $package = Package::with(['departures', 'rooms'])
            ->where('slug', $slug)->where('status', 'published')->firstOrFail();

        return Inertia::render('Packages/Show', ['package' => $package]);
    }
}
