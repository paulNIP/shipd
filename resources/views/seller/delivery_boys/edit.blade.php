@extends('seller.layouts.app')

@section('panel_content')

    <div class="col-lg-8 mx-auto px-0">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Edit Delivery Boy') }}</h5>
            </div>

            <form action="{{ route('seller.delivery-boys.update', $delivery_boy->id) }}" method="POST">
                @csrf
                <div class="card-body">

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Name') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="name" value="{{ $delivery_boy->name }}" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Email') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <input type="email" class="form-control" name="email" value="{{ $delivery_boy->email }}" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Phone') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="phone" value="{{ $delivery_boy->phone }}" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Password') }}</label>
                        <div class="col-sm-9">
                            <input type="password" class="form-control" name="password"
                                placeholder="{{ translate('Leave blank to keep the current password') }}">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Country') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <select class="form-control aiz-selectpicker" data-live-search="true" name="country_id" required>
                                <option value="">{{ translate('Select Country') }}</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @if ($delivery_boy->country == $country->name) selected @endif>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('State') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <select class="form-control aiz-selectpicker" data-live-search="true" name="state_id" required>
                                @foreach ($states as $state)
                                    <option value="{{ $state->id }}" @if ($delivery_boy->state == $state->name) selected @endif>
                                        {{ $state->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('City') }} <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <select class="form-control aiz-selectpicker" data-live-search="true" name="city_id" required>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @if ($delivery_boy->city == $city->name) selected @endif>
                                        {{ $city->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">
                                {{ translate('Orders are offered to delivery boys whose city matches the shipping address.') }}
                            </small>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Image') }}</label>
                        <div class="col-sm-9">
                            <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="false">
                                <div class="input-group-prepend">
                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                                </div>
                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                                <input type="hidden" name="avatar_original" value="{{ $delivery_boy->avatar_original }}" class="selected-files">
                            </div>
                            <div class="file-preview box sm"></div>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-3 col-from-label">{{ translate('Address') }}</label>
                        <div class="col-sm-9">
                            <textarea class="form-control" name="address">{{ $delivery_boy->address }}</textarea>
                        </div>
                    </div>

                    <div class="form-group mb-0 text-right">
                        <a href="{{ route('seller.delivery-boys.index') }}" class="btn btn-light">{{ translate('Cancel') }}</a>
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

            $(document).on('change', '[name=country_id]', function() {
                $.ajax({
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    url: "{{ route('seller.get-state') }}",
                    type: 'POST',
                    data: { country_id: $(this).val() },
                    success: function(response) {
                        var obj = JSON.parse(response);
                        if (obj != '') {
                            $('[name="state_id"]').html(obj);
                            AIZ.plugins.bootstrapSelect('refresh');
                        }
                    }
                });
            });

            $(document).on('change', '[name=state_id]', function() {
                $.ajax({
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    url: "{{ route('seller.get-city') }}",
                    type: 'POST',
                    data: { state_id: $(this).val() },
                    success: function(response) {
                        var obj = JSON.parse(response);
                        if (obj != '') {
                            $('[name="city_id"]').html(obj);
                            AIZ.plugins.bootstrapSelect('refresh');
                        }
                    }
                });
            });
        })(jQuery);
    </script>
@endsection
