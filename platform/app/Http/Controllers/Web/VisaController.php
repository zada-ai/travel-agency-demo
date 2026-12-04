<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\VisaType;
use Inertia\Inertia;

class VisaController extends Controller
{
    public function index()
    {
        $visaTypes = VisaType::with('country')
            ->where('status', 'published')
            ->get()
            ->map(fn (VisaType $v) => [
                'id' => $v->id,
                'name' => $v->name,
                'slug' => $v->slug,
                'country' => $v->country?->name,
                'entry_type' => $v->entry_type,
                'processing_days' => $v->processing_days,
                'fee' => $v->fee,
                'currency' => $v->currency,
            ]);

        return Inertia::render('Visa/Index', ['visaTypes' => $visaTypes]);
    }

    public function show(string $slug)
    {
        $visaType = VisaType::with('country')->where('slug', $slug)
            ->where('status', 'published')->firstOrFail();

        return Inertia::render('Visa/Show', ['visaType' => $visaType]);
    }
}
