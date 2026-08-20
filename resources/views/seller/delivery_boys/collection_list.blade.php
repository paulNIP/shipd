@extends('seller.layouts.app')

@section('panel_content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0 h6">{{ translate('Collected Histories') }}</h5>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ translate('Delivery Boy') }}</th>
                        <th class="text-center">{{ translate('Collected Amount') }}</th>
                        <th class="text-right">{{ translate('Created At') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($delivery_boy_collections as $key => $collection)
                        <tr>
                            <td>{{ ($key + 1) + ($delivery_boy_collections->currentPage() - 1) * $delivery_boy_collections->perPage() }}</td>
                            <td>{{ optional($collection->user)->name }}</td>
                            <td class="text-center">{{ single_price($collection->collection_amount) }}</td>
                            <td class="text-right">{{ $collection->created_at }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                {{ translate('You have not collected any cash from your delivery boys yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $delivery_boy_collections->appends(request()->input())->links() }}
            </div>
        </div>
    </div>
@endsection
