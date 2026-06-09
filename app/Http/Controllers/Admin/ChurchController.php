<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Models\Church;
use Inertia\Inertia;
use Inertia\Response;

class ChurchController extends Controller
{
    public function index(): Response
    {
        $churches = Church::withCount('users')
            ->with('features')
            ->orderBy('name')
            ->get()
            ->map(fn (Church $church) => [
                'id' => $church->id,
                'name' => $church->name,
                'slug' => $church->slug,
                'is_active' => $church->is_active,
                'users_count' => $church->users_count,
                'features' => $church->features->mapWithKeys(fn ($f) => [
                    $f->feature->value => $f->is_enabled,
                ]),
            ]);

        return Inertia::render('admin/churches/index', [
            'churches' => $churches,
            'available_features' => collect(Feature::cases())->map(fn (Feature $f) => [
                'value' => $f->value,
                'label' => $f->label(),
            ]),
        ]);
    }
}
