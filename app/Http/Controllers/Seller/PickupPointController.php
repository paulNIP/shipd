<?php

namespace App\Http\Controllers\Seller;

use App\Models\PickupPoint;
use App\Models\PickupPointTranslation;
use Auth;
use Illuminate\Http\Request;

class PickupPointController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (get_setting('pickup_point') != 1) {
                abort(404);
            }

            return $next($request);
        });
    }

    /**
     * Resolve a pickup point owned by the signed-in seller. Another seller's
     * point, or one of the platform's own, is a 404.
     */
    private function own_pickup_point($id)
    {
        return PickupPoint::forSeller(Auth::user()->id)->findOrFail($id);
    }

    public function index(Request $request)
    {
        $sort_search = null;
        $pickup_points = PickupPoint::forSeller(Auth::user()->id);

        if ($request->has('search')) {
            $sort_search = $request->search;
            $pickup_points = $pickup_points->where('name', 'like', '%' . $sort_search . '%');
        }

        $pickup_points = $pickup_points->orderBy('created_at', 'desc')->paginate(10);

        return view('seller.pickup_points.index', compact('pickup_points', 'sort_search'));
    }

    public function create()
    {
        return view('seller.pickup_points.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => 'required|max:255',
            'address' => 'required',
            'phone'   => 'required|max:15',
        ]);

        $pickup_point                        = new PickupPoint;
        $pickup_point->seller_id             = Auth::user()->id;
        $pickup_point->staff_id              = 0;
        $pickup_point->name                  = $request->name;
        $pickup_point->address               = $request->address;
        $pickup_point->phone                 = $request->phone;
        $pickup_point->pick_up_status        = $request->pick_up_status ? 1 : 0;
        $pickup_point->cash_on_pickup_status = $request->cash_on_pickup_status ? 1 : 0;
        $pickup_point->save();

        $this->save_translation($pickup_point, $request);

        flash(translate('Pickup point has been inserted successfully'))->success();
        return redirect()->route('seller.pickup-points.index');
    }

    public function edit($id)
    {
        $pickup_point = $this->own_pickup_point($id);

        return view('seller.pickup_points.edit', compact('pickup_point'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'    => 'required|max:255',
            'address' => 'required',
            'phone'   => 'required|max:15',
        ]);

        $pickup_point                        = $this->own_pickup_point($id);
        $pickup_point->name                  = $request->name;
        $pickup_point->address               = $request->address;
        $pickup_point->phone                 = $request->phone;
        $pickup_point->pick_up_status        = $request->pick_up_status ? 1 : 0;
        $pickup_point->cash_on_pickup_status = $request->cash_on_pickup_status ? 1 : 0;
        $pickup_point->save();

        $this->save_translation($pickup_point, $request);

        flash(translate('Pickup point has been updated successfully'))->success();
        return redirect()->route('seller.pickup-points.index');
    }

    /**
     * Toggle whether the point is currently accepting parcels, without
     * removing it from orders that already reference it.
     */
    public function toggle_status($id)
    {
        $pickup_point = $this->own_pickup_point($id);
        $pickup_point->pick_up_status = $pickup_point->pick_up_status == 1 ? 0 : 1;
        $pickup_point->save();

        flash(translate('Pickup point status has been updated'))->success();
        return back();
    }

    public function destroy($id)
    {
        $pickup_point = $this->own_pickup_point($id);

        // Orders keep a pickup_point_id, so a point still in use is closed
        // rather than deleted - otherwise those orders lose their address.
        $in_use = \App\Models\Order::where('pickup_point_id', $pickup_point->id)->exists();

        if ($in_use) {
            $pickup_point->pick_up_status = 0;
            $pickup_point->save();

            flash(translate('This pickup point is used by existing orders, so it has been closed instead of deleted.'))->warning();
            return back();
        }

        PickupPointTranslation::where('pickup_point_id', $pickup_point->id)->delete();
        $pickup_point->delete();

        flash(translate('Pickup point has been deleted successfully'))->success();
        return back();
    }

    private function save_translation($pickup_point, $request)
    {
        $lang = env('DEFAULT_LANGUAGE', 'en');

        $translation = PickupPointTranslation::where('lang', $lang)
            ->where('pickup_point_id', $pickup_point->id)
            ->first();

        if ($translation == null) {
            $translation = new PickupPointTranslation;
            $translation->lang = $lang;
            $translation->pickup_point_id = $pickup_point->id;
        }

        $translation->name    = $request->name;
        $translation->address = $request->address;
        $translation->save();
    }
}
