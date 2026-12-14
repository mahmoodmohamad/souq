<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingZoneRequest;
use App\Models\ShippingZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShippingZoneController extends Controller
{
    public function index(): View
    {
        return view('admin.shipping.index', ['zones' => ShippingZone::orderBy('cost')->get()]);
    }

    public function create(): View
    {
        return view('admin.shipping.form', ['zone' => new ShippingZone(['is_active' => true, 'min_days' => 1, 'max_days' => 3])]);
    }

    public function store(ShippingZoneRequest $request): RedirectResponse
    {
        ShippingZone::create($request->validated());

        return redirect()->route('admin.shipping.index')->with('status', __('souq.messages.saved'));
    }

    public function edit(ShippingZone $zone): View
    {
        return view('admin.shipping.form', ['zone' => $zone]);
    }

    public function update(ShippingZoneRequest $request, ShippingZone $zone): RedirectResponse
    {
        $zone->update($request->validated());

        return redirect()->route('admin.shipping.index')->with('status', __('souq.messages.saved'));
    }

    public function destroy(ShippingZone $zone): RedirectResponse
    {
        $zone->delete();

        return redirect()->route('admin.shipping.index')->with('status', __('souq.messages.deleted'));
    }
}
