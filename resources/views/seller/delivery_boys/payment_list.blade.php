@extends('seller.layouts.app')

@section('panel_content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">{{ translate('Payment Histories') }}</h5>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ translate('Delivery Boy') }}</th>
                        <th class="text-center">{{ translate('Payment Amount') }}</th>
                        <th class="text-right">{{ translate('Created At') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($delivery_boy_payments as $key => $payment)
                        <tr>
                            <td>{{ ($key + 1) + ($delivery_boy_payments->currentPage() - 1) * $delivery_boy_payments->perPage() }}</td>
                            <td>{{ optional($payment->user)->name }}</td>
                            <td class="text-center">{{ single_price($payment->payment) }}</td>
                            <td class="text-right">{{ $payment->created_at }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                {{ translate('You have not paid any of your delivery boys yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $delivery_boy_payments->appends(request()->input())->links() }}
            </div>
        </div>
    </div>
@endsection
