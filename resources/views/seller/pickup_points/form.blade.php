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

    <div class="alert alert-info">
        {{ translate('Customers buying from your shop can choose to collect their order at any of your open pickup locations.') }}
    </div>

    <div class="form-group row">
        <label class="col-sm-3 col-from-label">{{ translate('Name') }} <span class="text-danger">*</span></label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="name" required
                value="{{ old('name', $pickup_point->name ?? '') }}"
                placeholder="{{ translate('e.g. Kampala Road Branch') }}">
        </div>
    </div>

    <div class="form-group row">
        <label class="col-sm-3 col-from-label">{{ translate('Address') }} <span class="text-danger">*</span></label>
        <div class="col-sm-9">
            <textarea class="form-control" name="address" rows="3" required>{{ old('address', $pickup_point->address ?? '') }}</textarea>
        </div>
    </div>

    <div class="form-group row">
        <label class="col-sm-3 col-from-label">{{ translate('Phone') }} <span class="text-danger">*</span></label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="phone" required maxlength="15"
                value="{{ old('phone', $pickup_point->phone ?? '') }}">
        </div>
    </div>

    <div class="form-group row">
        <label class="col-sm-3 col-from-label">{{ translate('Open For Pickup') }}</label>
        <div class="col-sm-9">
            <label class="aiz-switch aiz-switch-success mb-0">
                <input type="checkbox" name="pick_up_status" value="1"
                    @if (old('pick_up_status', $pickup_point->pick_up_status ?? 1) == 1) checked @endif>
                <span></span>
            </label>
            <small class="d-block text-muted">
                {{ translate('Only open locations are offered to customers at checkout.') }}
            </small>
        </div>
    </div>

    <div class="form-group row">
        <label class="col-sm-3 col-from-label">{{ translate('Cash On Pickup') }}</label>
        <div class="col-sm-9">
            <label class="aiz-switch aiz-switch-success mb-0">
                <input type="checkbox" name="cash_on_pickup_status" value="1"
                    @if (old('cash_on_pickup_status', $pickup_point->cash_on_pickup_status ?? 0) == 1) checked @endif>
                <span></span>
            </label>
            <small class="d-block text-muted">
                {{ translate('Let the customer pay when they collect the order here.') }}
            </small>
        </div>
    </div>

    <div class="form-group mb-0 text-right">
        <a href="{{ route('seller.pickup-points.index') }}" class="btn btn-light">{{ translate('Cancel') }}</a>
        <button type="submit" class="btn btn-primary">{{ translate('Save') }}</button>
    </div>
</div>
