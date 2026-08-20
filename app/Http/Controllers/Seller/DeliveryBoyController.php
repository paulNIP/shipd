<?php

namespace App\Http\Controllers\Seller;

use App\Models\City;
use App\Models\Country;
use App\Models\DeliveryBoy;
use App\Models\DeliveryBoyCollection;
use App\Models\DeliveryBoyPayment;
use App\Models\Order;
use App\Models\SellerDeliveryConfig;
use App\Models\State;
use App\Models\User;
use App\Utility\EmailUtility;
use Auth;
use Hash;
use Illuminate\Http\Request;

class DeliveryBoyController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!addon_is_activated('delivery_boy')) {
                abort(404);
            }

            return $next($request);
        });
    }

    /**
     * Resolve a delivery boy that belongs to the signed-in seller. Anything
     * else - another seller's delivery boy, or an unbound one - is a 404, so
     * every action below is safe to write without repeating the check.
     */
    private function own_delivery_boy($delivery_boy_user_id)
    {
        return DeliveryBoy::with('user')
            ->forSeller(Auth::user()->id)
            ->where('user_id', $delivery_boy_user_id)
            ->firstOrFail();
    }

    private function own_delivery_boy_ids()
    {
        return DeliveryBoy::forSeller(Auth::user()->id)->pluck('user_id');
    }

    /**
     * All Delivery Boy.
     */
    public function index(Request $request)
    {
        $sort_search = null;
        $delivery_boys = DeliveryBoy::with('user')->forSeller(Auth::user()->id);

        if ($request->has('search')) {
            $sort_search = $request->search;
            $user_ids = User::where('user_type', 'delivery_boy')->where(function ($user) use ($sort_search) {
                $user->where('name', 'like', '%' . $sort_search . '%')
                    ->orWhere('email', 'like', '%' . $sort_search . '%');
            })->pluck('id')->toArray();

            $delivery_boys = $delivery_boys->whereIn('user_id', $user_ids);
        }

        $delivery_boys = $delivery_boys->orderBy('created_at', 'desc')->paginate(15);

        // One grouped query for the whole page instead of a count per row.
        $active_counts = Order::where('seller_id', Auth::user()->id)
            ->whereIn('assign_delivery_boy', $delivery_boys->pluck('user_id'))
            ->whereNotIn('delivery_status', ['delivered', 'cancelled'])
            ->selectRaw('assign_delivery_boy, count(*) as total')
            ->groupBy('assign_delivery_boy')
            ->pluck('total', 'assign_delivery_boy');

        return view('seller.delivery_boys.index', compact('delivery_boys', 'sort_search', 'active_counts'));
    }

    /**
     * Add Delivery Boy.
     */
    public function create()
    {
        $countries = Country::where('status', 1)->get();
        return view('seller.delivery_boys.create', compact('countries'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required',
            'email'      => 'required|unique:users|max:255',
            'phone'      => 'required',
            'password'   => 'required',
            'country_id' => 'required',
            'state_id'   => 'required',
            'city_id'    => 'required',
        ]);

        $password = $request->password;
        $country = Country::where('id', $request->country_id)->first();
        $state = State::where('id', $request->state_id)->first();
        $city = City::where('id', $request->city_id)->first();

        $user                    = new User;
        $user->user_type         = 'delivery_boy';
        $user->name              = $request->name;
        $user->email             = $request->email;
        $user->phone             = $request->phone;
        $user->country           = $country->name;
        $user->state             = $state->name;
        $user->city              = $city->name;
        $user->avatar_original   = $request->avatar_original;
        $user->address           = $request->address;
        $user->email_verified_at = date("Y-m-d H:i:s");
        $user->password          = Hash::make($password);
        $user->save();

        // Bound to the creating seller, never chosen by the seller.
        $delivery_boy            = new DeliveryBoy;
        $delivery_boy->user_id   = $user->id;
        $delivery_boy->seller_id = Auth::user()->id;
        $delivery_boy->save();

        // EmailUtility ships with the delivery boy addon and is absent in some
        // installs, so creation must not depend on it being there.
        if (class_exists(EmailUtility::class)) {
            try {
                EmailUtility::deliveryBoyRegEmail(
                    ['deliveryboy_reg_email_to_admin', 'registration_from_system_email_to_deliveryboy'],
                    $user,
                    $password
                );
            } catch (\Throwable $e) {
            }
        }

        flash(translate('Delivery Boy has been created successfully'))->success();
        return redirect()->route('seller.delivery-boys.index');
    }

    public function edit($id)
    {
        $delivery_boy = $this->own_delivery_boy($id)->user;
        $countries = Country::where('status', 1)->get();
        $states = State::where('status', 1)->get();
        $cities = City::where('status', 1)->get();

        return view('seller.delivery_boys.edit', compact('delivery_boy', 'countries', 'states', 'cities'));
    }

    public function update(Request $request, $id)
    {
        $delivery_boy = $this->own_delivery_boy($id)->user;

        $request->validate([
            'name'       => 'required',
            'email'      => 'required|unique:users,email,' . $delivery_boy->id,
            'phone'      => 'required',
            'country_id' => 'required',
            'state_id'   => 'required',
            'city_id'    => 'required',
        ]);

        $country = Country::where('id', $request->country_id)->first();
        $state = State::where('id', $request->state_id)->first();
        $city = City::where('id', $request->city_id)->first();

        $delivery_boy->name            = $request->name;
        $delivery_boy->email           = $request->email;
        $delivery_boy->phone           = $request->phone;
        $delivery_boy->country         = $country->name;
        $delivery_boy->state           = $state->name;
        $delivery_boy->city            = $city->name;
        $delivery_boy->avatar_original = $request->avatar_original;
        $delivery_boy->address         = $request->address;

        if (strlen($request->password) > 0) {
            $delivery_boy->password = Hash::make($request->password);
        }

        $delivery_boy->save();

        flash(translate('Delivery Boy has been updated successfully'))->success();
        return redirect()->route('seller.delivery-boys.index');
    }

    public function ban($id)
    {
        $user = $this->own_delivery_boy($id)->user;

        $user->banned = $user->banned == 1 ? 0 : 1;
        $user->save();

        flash($user->banned == 1
            ? translate('Delivery Boy has been banned successfully')
            : translate('Delivery Boy has been unbanned successfully'))->success();

        return back();
    }

    /**
     * One delivery boy, with the orders of this seller they are carrying.
     */
    public function show($id)
    {
        $delivery_boy = $this->own_delivery_boy($id);

        // Scoped to this seller's orders only, so a shared history stays private.
        $orders = Order::where('assign_delivery_boy', $delivery_boy->user_id)
            ->where('seller_id', Auth::user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $counts = [
            'assigned'   => $this->count_for($delivery_boy->user_id, ['pending', 'confirmed']),
            'picked_up'  => $this->count_for($delivery_boy->user_id, ['picked_up']),
            'on_the_way' => $this->count_for($delivery_boy->user_id, ['on_the_way']),
            'delivered'  => $this->count_for($delivery_boy->user_id, ['delivered']),
            'cancelled'  => $this->count_for($delivery_boy->user_id, ['cancelled']),
        ];

        return view('seller.delivery_boys.show', compact('delivery_boy', 'orders', 'counts'));
    }

    private function count_for($delivery_boy_user_id, $statuses)
    {
        return Order::where('assign_delivery_boy', $delivery_boy_user_id)
            ->where('seller_id', Auth::user()->id)
            ->whereIn('delivery_status', $statuses)
            ->count();
    }

    /**
     * Collect the cash a delivery boy is holding on the seller's behalf.
     */
    public function order_collection_form(Request $request)
    {
        $delivery_boy_info = $this->own_delivery_boy($request->id);

        return view('seller.delivery_boys.order_collection_form', compact('delivery_boy_info'));
    }

    public function collection_from_delivery_boy(Request $request)
    {
        $delivery_boy = $this->own_delivery_boy($request->delivery_boy_id);

        if ($request->payout_amount > $delivery_boy->total_collection) {
            flash(translate('Collection Amount cannot Be Larger Than Collected Amount'))->error();
            return redirect()->route('seller.delivery-boys.index');
        }

        $delivery_boy->total_collection -= $request->payout_amount;

        if ($delivery_boy->save()) {
            $collection                    = new DeliveryBoyCollection;
            $collection->user_id           = $delivery_boy->user_id;
            $collection->collection_amount = $request->payout_amount;
            $collection->save();

            flash(translate('Collection From Delivery Boy Successfully'))->success();
        } else {
            flash(translate('Something went wrong'))->error();
        }

        return redirect()->route('seller.delivery-boys.index');
    }

    /**
     * Pay a delivery boy what they have earned.
     */
    public function delivery_earning_form(Request $request)
    {
        $delivery_boy_info = $this->own_delivery_boy($request->id);

        return view('seller.delivery_boys.delivery_earning_form', compact('delivery_boy_info'));
    }

    public function paid_to_delivery_boy(Request $request)
    {
        $delivery_boy = $this->own_delivery_boy($request->delivery_boy_id);

        if ($request->paid_amount > $delivery_boy->total_earning) {
            flash(translate('Paid Amount cannot Be Larger Than Payable Amount'))->error();
            return redirect()->route('seller.delivery-boys.index');
        }

        $delivery_boy->total_earning -= $request->paid_amount;

        if ($delivery_boy->save()) {
            $payment          = new DeliveryBoyPayment;
            $payment->user_id = $delivery_boy->user_id;
            $payment->payment = $request->paid_amount;
            $payment->save();

            flash(translate('Pay To Delivery Boy Successfully'))->success();
        } else {
            flash(translate('Something went wrong'))->error();
        }

        return redirect()->route('seller.delivery-boys.index');
    }

    /**
     * Payment Histories - only for this seller's delivery boys.
     */
    public function payment_histories()
    {
        $delivery_boy_payments = DeliveryBoyPayment::with('user')
            ->whereIn('user_id', $this->own_delivery_boy_ids())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('seller.delivery_boys.payment_list', compact('delivery_boy_payments'));
    }

    /**
     * Collected Histories - only for this seller's delivery boys.
     */
    public function collection_histories()
    {
        $delivery_boy_collections = DeliveryBoyCollection::with('user')
            ->whereIn('user_id', $this->own_delivery_boy_ids())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('seller.delivery_boys.collection_list', compact('delivery_boy_collections'));
    }

    /**
     * Cancel Request - raised by a delivery boy against one of this seller's
     * orders, so the list is scoped by the order's seller rather than by rider.
     */
    public function cancel_request_list()
    {
        $cancel_requests = Order::where('seller_id', Auth::user()->id)
            ->where('cancel_request', 1)
            ->where('delivery_status', '!=', 'cancelled')
            ->orderBy('cancel_request_at', 'desc')
            ->paginate(10);

        return view('seller.delivery_boys.cancel_request_list', compact('cancel_requests'));
    }

    /**
     * Configuration - how this seller pays their own delivery boys.
     */
    public function configuration()
    {
        $config = SellerDeliveryConfig::resolve(Auth::user()->id);

        return view('seller.delivery_boys.configuration', compact('config'));
    }

    public function configuration_update(Request $request)
    {
        $request->validate([
            'payment_type' => 'required|in:salary,commission',
            'commission'   => 'nullable|numeric|min:0',
            'salary'       => 'nullable|numeric|min:0',
        ]);

        $config = SellerDeliveryConfig::where('seller_id', Auth::user()->id)->first();

        if ($config == null) {
            $config = new SellerDeliveryConfig;
            $config->seller_id = Auth::user()->id;
        }

        $config->payment_type = $request->payment_type;
        $config->commission   = $request->commission ?? 0;
        $config->salary       = $request->salary ?? 0;
        $config->save();

        flash(translate('Delivery boy configuration has been updated'))->success();
        return back();
    }
}
