@extends('seller.layouts.app')

@section('panel_content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">{{ translate('Cancel Request') }}</h5>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ translate('Order Code') }}</th>
                        <th data-breakpoints="lg">{{ translate('Delivery Boy') }}</th>
                        <th data-breakpoints="lg">{{ translate('Amount') }}</th>
                        <th>{{ translate('Delivery Status') }}</th>
                        <th data-breakpoints="lg">{{ translate('Requested At') }}</th>
                        <th class="text-right">{{ translate('Options') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cancel_requests as $key => $order)
                        <tr>
                            <td>{{ ($key + 1) + ($cancel_requests->currentPage() - 1) * $cancel_requests->perPage() }}</td>
                            <td>{{ $order->code }}</td>
                            <td>{{ optional($order->delivery_boy)->name }}</td>
                            <td>{{ single_price($order->grand_total) }}</td>
                            <td>
                                <span class="badge badge-inline badge-info">
                                    {{ translate(ucfirst(str_replace('_', ' ', $order->delivery_status))) }}
                                </span>
                            </td>
                            <td>{{ $order->cancel_request_at }}</td>
                            <td class="text-right">
                                <a href="{{ route('seller.orders.show', encrypt($order->id)) }}"
                                    class="btn btn-soft-primary btn-icon btn-circle btn-sm"
                                    title="{{ translate('Open order') }}">
                                    <i class="las la-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                {{ translate('No delivery boy has requested to cancel one of your orders.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $cancel_requests->appends(request()->input())->links() }}
            </div>
        </div>
    </div>
@endsection
