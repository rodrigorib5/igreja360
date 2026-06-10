<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Models\Church;
use App\Models\ChurchFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class ChurchFeatureController extends Controller
{
    public function update(Request $request, Church $church): RedirectResponse
    {
        $validated = $request->validate([
            'feature' => ['required', new Enum(Feature::class)],
            'is_enabled' => ['required', 'boolean'],
        ]);

        ChurchFeature::updateOrCreate(
            ['ig001_church_id' => $church->getKey(), 'feature' => $validated['feature']],
            ['is_enabled' => $validated['is_enabled']],
        );

        return back();
    }
}
