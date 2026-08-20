@extends('seller.layouts.app')

@section('panel_content')
    <div class="card">
        <div class="card-header d-block d-lg-flex">
            <h5 class="mb-0 h6">{{ translate('My Pickup Locations') }}</h5>
            <div class="ml-auto d-flex">
                <form class="mr-2" id="sort_pickup_points" action="" method="GET">
                    <div style="min-width: 220px;">
                        <input type="text" class="form-control" id="search" name="search"
                            @isset($sort_search) value="{{ $sort_search }}" @endisset
                            placeholder="{{ translate('Type name & Enter') }}">
                    </div>
                </form>
                <a href="{{ route('seller.pickup-points.create') }}" class="btn btn-primary">
                    {{ translate('Add New Pickup Location') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ translate('Name') }}</th>
                        <th data-breakpoints="lg">{{ translate('Address') }}</th>
                        <th data-breakpoints="lg">{{ translate('Phone') }}</th>
                        <th>{{ translate('Cash On Pickup') }}</th>
                        <th>{{ translate('Open') }}</th>
                        <th class="text-right">{{ translate('Options') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pickup_points as $key => $pickup_point)
                        <tr>
                            <td>{{ ($key + 1) + ($pickup_points->currentPage() - 1) * $pickup_points->perPage() }}</td>
                            <td>{{ $pickup_point->getTranslation('name') }}</td>
                            <td>{{ $pickup_point->getTranslation('address') }}</td>
                            <td>{{ $pickup_point->phone }}</td>
                            <td>
                                @if ($pickup_point->cash_on_pickup_status == 1)
                                    <span class="badge badge-inline badge-success">{{ translate('Yes') }}</span>
                                @else
                                    <span class="badge badge-inline badge-secondary">{{ translate('No') }}</span>
                                @endif
                            </td>
                            <td>
                                <label class="aiz-switch aiz-switch-success mb-0">
                                    <input type="checkbox" onchange="location.href='{{ route('seller.pickup-points.toggle-status', $pickup_point->id) }}';"
                                        @if ($pickup_point->pick_up_status == 1) checked @endif>
                                    <span></span>
                                </label>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('seller.pickup-points.edit', $pickup_point->id) }}"
                                    class="btn btn-soft-primary btn-icon btn-circle btn-sm" title="{{ translate('Edit') }}">
                                    <i class="las la-edit"></i>
                                </a>
                                <a href="#" onclick="confirm_delete('{{ route('seller.pickup-points.destroy', $pickup_point->id) }}');"
                                    class="btn btn-soft-danger btn-icon btn-circle btn-sm" title="{{ translate('Delete') }}">
                                    <i class="las la-trash"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                {{ translate('You have no pickup locations yet. Add one so customers can collect their orders from you.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $pickup_points->appends(request()->input())->links() }}
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#search').on('keyup', function(e) {
                if (e.keyCode == 13) {
                    $('#sort_pickup_points').submit();
                }
            });
        });

        function confirm_delete(url) {
            if (confirm('{{ translate('Are you sure?') }}')) {
                window.location.href = url;
            }
        }
    </script>
@endsection
