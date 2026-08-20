@extends('seller.layouts.app')

@section('panel_content')

    <div class="card">
        <div class="card-header d-block d-lg-flex">
            <h5 class="mb-0 h6">{{ translate('My Delivery Boys') }}</h5>
            <div class="ml-auto d-flex">
                <form class="mr-2" id="sort_delivery_boys" action="" method="GET">
                    <div class="" style="min-width: 250px;">
                        <input type="text" class="form-control" id="search" name="search"
                            @isset($sort_search) value="{{ $sort_search }}" @endisset
                            placeholder="{{ translate('Type email or name & Enter') }}">
                    </div>
                </form>
                <a href="{{ route('seller.delivery-boys.create') }}" class="btn btn-primary">
                    {{ translate('Add New Delivery Boy') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table aiz-table mb-0">
                <thead>
                    <tr>
                        <th data-breakpoints="lg">#</th>
                        <th>{{ translate('Name') }}</th>
                        <th data-breakpoints="lg">{{ translate('Email Address') }}</th>
                        <th data-breakpoints="lg">{{ translate('Phone') }}</th>
                        <th data-breakpoints="lg">{{ translate('City') }}</th>
                        <th>{{ translate('Active Deliveries') }}</th>
                        <th>{{ translate('Earning') }}</th>
                        <th>{{ translate('Collection') }}</th>
                        <th width="10%">{{ translate('Options') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($delivery_boys as $key => $delivery_boy)
                        <tr>
                            <td>{{ ($key + 1) + ($delivery_boys->currentPage() - 1) * $delivery_boys->perPage() }}</td>
                            <td>
                                @if ($delivery_boy->user->banned == 1)
                                    <i class="las la-ban text-danger" aria-hidden="true"></i>
                                @endif
                                {{ $delivery_boy->user->name }}
                            </td>
                            <td>{{ $delivery_boy->user->email }}</td>
                            <td>{{ $delivery_boy->user->phone }}</td>
                            <td>{{ $delivery_boy->user->city }}</td>
                            <td>{{ $active_counts[$delivery_boy->user_id] ?? 0 }}</td>
                            <td>{{ single_price($delivery_boy->total_earning) }}</td>
                            <td>{{ single_price($delivery_boy->total_collection) }}</td>
                            <td>
                                <div class="dropdown">
                                    <button type="button"
                                        class="btn btn-sm btn-circle btn-soft-primary btn-icon dropdown-toggle no-arrow"
                                        data-toggle="dropdown">
                                        <i class="las la-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-xs">
                                        <a href="{{ route('seller.delivery-boys.show', $delivery_boy->user_id) }}"
                                            class="dropdown-item">{{ translate('View Deliveries') }}</a>
                                        <a href="{{ route('seller.delivery-boys.edit', $delivery_boy->user_id) }}"
                                            class="dropdown-item">{{ translate('Edit') }}</a>
                                        <a href="#" onclick="show_order_collection_modal('{{ $delivery_boy->user_id }}');"
                                            class="dropdown-item">{{ translate('Go to Collection') }}</a>
                                        <a href="#" onclick="show_delivery_earning_modal('{{ $delivery_boy->user_id }}');"
                                            class="dropdown-item">{{ translate('Go to Payment') }}</a>
                                        @if ($delivery_boy->user->banned != 1)
                                            <a href="#" onclick="confirm_ban('{{ route('seller.delivery-boys.ban', $delivery_boy->user_id) }}');"
                                                class="dropdown-item">
                                                {{ translate('Ban this delivery boy') }}
                                            </a>
                                        @else
                                            <a href="#" onclick="confirm_ban('{{ route('seller.delivery-boys.ban', $delivery_boy->user_id) }}');"
                                                class="dropdown-item">
                                                {{ translate('Unban this delivery boy') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                {{ translate('You have no delivery boys yet. Add one, or ask the admin to assign one to your shop.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="aiz-pagination">
                {{ $delivery_boys->appends(request()->input())->links() }}
            </div>
        </div>
    </div>

    <div class="modal fade" id="delivery_boy_modal">
        <div class="modal-dialog">
            <div class="modal-content" id="delivery_boy_modal_content"></div>
        </div>
    </div>

@endsection

@section('script')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#search').on('keyup', function(e) {
                if (e.keyCode == 13) {
                    $('#sort_delivery_boys').submit();
                }
            });
        });

        function load_delivery_boy_modal(url, id) {
            $.post(url, {
                _token: '{{ @csrf_token() }}',
                id: id
            }, function(data) {
                $('#delivery_boy_modal_content').html(data);
                $('#delivery_boy_modal').modal('show');
            });
        }

        function show_order_collection_modal(id) {
            load_delivery_boy_modal('{{ route('seller.delivery-boys.order-collection') }}', id);
        }

        function show_delivery_earning_modal(id) {
            load_delivery_boy_modal('{{ route('seller.delivery-boys.delivery-earning') }}', id);
        }

        function confirm_ban(url) {
            if (confirm('{{ translate('Are you sure?') }}')) {
                window.location.href = url;
            }
        }
    </script>
@endsection
