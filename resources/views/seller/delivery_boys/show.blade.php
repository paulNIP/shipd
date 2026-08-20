@extends('seller.layouts.app')

@section('panel_content')

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">{{ $delivery_boy->user->name }}</h5>
            <div class="ml-auto">
                <a href="{{ route('seller.delivery-boys.index') }}" class="btn btn-soft-secondary btn-sm">
                    {{ translate('Back to My Delivery Boys') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-sm">
                        <tr>
                            <td class="text-muted">{{ translate('Email Address') }}</td>
                            <td>{{ $delivery_boy->user->email }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translate('Phone') }}</td>
                            <td>{{ $delivery_boy->user->phone }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translate('City') }}</td>
                            <td>{{ $delivery_boy->user->city }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translate('Status') }}</td>
                            <td>
                                @if ($delivery_boy->user->banned == 1)
                                    <span class="badge badge-inline badge-danger">{{ translate('Banned') }}</span>
                                @else
                                    <span class="badge badge-inline badge-success">{{ translate('Active') }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <div class="row text-center">
                        @foreach ([
                            'assigned' => translate('Assigned'),
                            'picked_up' => translate('Picked Up'),
                            'on_the_way' => translate('On The Way'),
                            'delivered' => translate('Delivered'),
                            'cancelled' => translate('Cancelled'),
                        ] as $key => $label)
                            <div class="col-6 mb-3">
                                <div class="border rounded py-2">
                                    <div class="h4 mb-0">{{ $counts[$key] }}</div>
                                    <small class="text-muted">{{ $label }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">{{ translate('Your Orders With This Delivery Boy') }}</h5>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th>{{ translate('Order Code') }}</th>
                        <th data-breakpoints="lg">{{ translate('Date') }}</th>
                        <th data-breakpoints="lg">{{ translate('Amount') }}</th>
                        <th>{{ translate('Delivery Status') }}</th>
                        <th data-breakpoints="lg">{{ translate('Payment Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('seller.orders.show', encrypt($order->id)) }}">
                                    {{ $order->code }}
                                </a>
                            </td>
                            <td>{{ date('d-m-Y', $order->date) }}</td>
                            <td>{{ single_price($order->grand_total) }}</td>
                            <td>
                                <span class="badge badge-inline badge-info">
                                    {{ translate(ucfirst(str_replace('_', ' ', $order->delivery_status))) }}
                                </span>
                            </td>
                            <td>
                                @if ($order->payment_status == 'paid')
                                    <span class="badge badge-inline badge-success">{{ translate('Paid') }}</span>
                                @else
                                    <span class="badge badge-inline badge-warning">{{ translate('Unpaid') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                {{ translate('No orders of yours have been given to this delivery boy yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $orders->appends(request()->input())->links() }}
            </div>
        </div>
    </div>

@endsection
