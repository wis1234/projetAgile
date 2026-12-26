<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\RecruitmentCommune;
use App\Models\RecruitmentZone;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentZoneController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-recruitment');

        $zones = RecruitmentZone::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->withCount(['communes', 'assignedCandidates', 'preferredCandidates'])
            ->get();

        $communesQuery = RecruitmentCommune::query()
            ->with('zone:id,name,color')
            ->orderBy('department')
            ->orderBy('name');

        if ($request->filled('department')) {
            $communesQuery->where('department', $request->input('department'));
        }

        if ($request->filled('zone_id')) {
            if ($request->input('zone_id') === 'unassigned') {
                $communesQuery->whereNull('zone_id');
            } else {
                $communesQuery->where('zone_id', (int) $request->input('zone_id'));
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $communesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $departments = RecruitmentCommune::query()->distinct()->orderBy('department')->pluck('department');

        return Inertia::render('RecruitmentManagement/Zones/Index', [
            'zones' => $zones,
            'communes' => $communesQuery->get(),
            'departments' => $departments,
            'filters' => $request->only(['department', 'zone_id', 'search']),
            'canConfigure' => Gate::allows('admin-recruitment') || $request->user()?->hasRole('manager'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'nullable|string|max:40|unique:recruitment_zones,code',
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:20',
            'target_quota' => 'nullable|integer|min:0|max:10000',
            'is_active' => 'boolean',
        ]);

        $zone = RecruitmentZone::create([
            'name' => $validated['name'],
            'code' => $validated['code'] ? Str::upper(Str::slug($validated['code'], '-')) : Str::upper(Str::slug($validated['name'], '-')),
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? '#2563EB',
            'target_quota' => $validated['target_quota'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) RecruitmentZone::query()->max('sort_order') + 1,
        ]);

        try {
            ActivityLogger::log('recruitment_zone_created', "Zone de recrutement créée : {$zone->name}", $zone);
        } catch (\Throwable) {}

        return back()->with('success', "Zone « {$zone->name} » créée.");
    }

    public function update(Request $request, RecruitmentZone $zone): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => ['required', 'string', 'max:40', Rule::unique('recruitment_zones', 'code')->ignore($zone->id)],
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:20',
            'target_quota' => 'nullable|integer|min:0|max:10000',
            'is_active' => 'boolean',
        ]);

        $zone->update([
            'name' => $validated['name'],
            'code' => Str::upper(Str::slug($validated['code'], '-')),
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? $zone->color,
            'target_quota' => $validated['target_quota'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Zone « {$zone->name} » mise à jour.");
    }

    public function assignCommunes(Request $request): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'commune_ids' => 'required|array|min:1',
            'commune_ids.*' => 'exists:recruitment_communes,id',
            'zone_id' => 'nullable|exists:recruitment_zones,id',
        ]);

        RecruitmentCommune::query()
            ->whereIn('id', $validated['commune_ids'])
            ->update(['zone_id' => $validated['zone_id'] ?? null]);

        return back()->with('success', count($validated['commune_ids']) . ' commune(s) mise(s) à jour.');
    }

    public function storeCommune(Request $request): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'department' => 'required|string|max:100',
            'name' => 'required|string|max:120',
            'zone_id' => 'nullable|exists:recruitment_zones,id',
            'aliases' => 'nullable|string|max:500',
        ]);

        $slug = Str::slug($validated['department'] . '-' . $validated['name']);
        $aliases = array_values(array_filter(array_map('trim', explode(',', (string) ($validated['aliases'] ?? '')))));

        RecruitmentCommune::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'department' => $validated['department'],
                'name' => $validated['name'],
                'zone_id' => $validated['zone_id'] ?? null,
                'aliases' => $aliases,
                'is_active' => true,
            ]
        );

        return back()->with('success', "Commune « {$validated['name']} » enregistrée.");
    }
}
