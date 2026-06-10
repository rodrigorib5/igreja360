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
            ->orderBy('ig001_name_s')
            ->get()
            ->map(fn (Church $church) => [
                'id' => $church->getKey(),
                'name' => $church->ig001_name_s,
                'slug' => $church->ig001_slug_s,
                'is_active' => $church->ig001_is_active_bol,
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
