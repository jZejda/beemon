<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Hive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeviceController extends Controller
{
    public function store(Request $request, Hive $hive): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $device = new Device(['name' => $data['name'], 'hive_id' => $hive->id, 'active' => true]);
        $key = $device->issueKey();
        $device->save();

        return back()->with('new_key', ['device' => $device->name, 'key' => $key]);
    }

    /** Nový klíč, starý přestane okamžitě platit. */
    public function regenerate(Device $device): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $key = $device->issueKey();
        $device->save();

        return back()->with('new_key', ['device' => $device->name, 'key' => $key]);
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $device->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ]));

        return back();
    }

    public function destroy(Device $device): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $device->delete();

        return back();
    }
}
