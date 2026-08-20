@extends('seller.layouts.app')

@section('panel_content')
    <div class="col-lg-8 mx-auto px-0">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Delivery Boy Configuration') }}</h5>
            </div>
            <form class="form-horizontal" action="{{ route('seller.delivery-boys.configuration.update') }}" method="POST">
                @csrf
                <div class="card-body">

                    @if ($config['inherited'])
                        <div class="alert alert-info">
                            {{ translate('You are currently using the platform default. Saving here sets your own terms for your own delivery boys.') }}
                        </div>
                    @endif

                    <div class="form-group row">
                        <label class="col-sm-4 col-from-label">{{ translate('Payment Type') }}</label>
                        <div class="col-sm-8">
                            <label class="mr-3">
                                <input type="radio" name="payment_type" value="commission"
                                    @if ($config['payment_type'] == 'commission') checked @endif>
                                {{ translate('Commission per delivery') }}
                            </label>
                            <label>
                                <input type="radio" name="payment_type" value="salary"
                                    @if ($config['payment_type'] == 'salary') checked @endif>
                                {{ translate('Monthly salary') }}
                            </label>
                        </div>
                    </div>

                    <div class="form-group row" id="commission_row">
                        <label class="col-sm-4 col-from-label">{{ translate('Commission Per Delivery') }}</label>
                        <div class="col-sm-8">
                            <input type="number" step="0.01" min="0" class="form-control" name="commission"
                                value="{{ $config['commission'] }}">
                            <small class="text-muted">
                                {{ translate('Added to the delivery boy earning each time one of your orders is delivered.') }}
                            </small>
                        </div>
                    </div>

                    <div class="form-group row" id="salary_row">
                        <label class="col-sm-4 col-from-label">{{ translate('Monthly Salary') }}</label>
                        <div class="col-sm-8">
                            <input type="number" step="0.01" min="0" class="form-control" name="salary"
                                value="{{ $config['salary'] }}">
                        </div>
                    </div>

                    <div class="form-group mb-0 text-right">
                        <button type="submit" class="btn btn-primary">{{ translate('Save') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        (function($) {
            "use strict";

            function toggle_rows() {
                var type = $('[name=payment_type]:checked').val();
                $('#commission_row').toggle(type == 'commission');
                $('#salary_row').toggle(type == 'salary');
            }

            $(document).on('change', '[name=payment_type]', toggle_rows);
            $(document).ready(toggle_rows);
        })(jQuery);
    </script>
@endsection
