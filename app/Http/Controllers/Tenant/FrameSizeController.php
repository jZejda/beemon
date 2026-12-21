<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\CustomFrameSize;
use App\Support\FrameCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FrameSizeController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        return Inertia::render('boxes/frame-sizes', ['sizes' => FrameCatalog::all()->values()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'width' => ['required', 'numeric', 'between:10,99'],
            'height' => ['required', 'numeric', 'between:5,99'],
        ]);

        CustomFrameSize::create($data + ['favorite' => true]);

        return back();
    }

    public function favorite(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $data = $request->validate([
            'code' => ['required', Rule::in(FrameCatalog::all()->keys()->all())],
            'favorite' => ['required', 'boolean'],
        ]);

        $size = FrameCatalog::all()->get($data['code']);
        $row = $size['custom_id'] ?? null
            ? CustomFrameSize::findOrFail($size['custom_id'])
            : CustomFrameSize::firstOrNew(['preset' => $data['code']]);
        $row->favorite = (bool) $data['favorite'];
        $row->save();

        return back();
    }

    /** Vlastní míru jde smazat, jen když ji žádný nástavek nepoužívá. */
    public function destroy(CustomFrameSize $frameSize): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        abort_if($frameSize->preset !== null, 404);

        if (Box::where('frame_size', $frameSize->code())->exists()) {
            return back()->withErrors(['frame_size' => 'Míru používají nástavky, proto ji nejde smazat.']);
        }

        $frameSize->delete();

        return back();
    }
}
