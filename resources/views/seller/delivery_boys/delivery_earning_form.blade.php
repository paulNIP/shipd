<div class="modal-header">
    <h5 class="mb-0 h6">{{ translate('Pay To Delivery Boy') }}</h5>
    <button type="button" class="close" data-dismiss="modal"></button>
</div>

<form class="form-horizontal" action="{{ route('seller.delivery-boys.pay') }}" method="POST">
    <div class="modal-body">
        @csrf
        <div class="form-group row">
            <label class="col-md-5 col-from-label">{{ translate('Delivery Boy') }}</label>
            <div class="col-md-7">
                <input type="hidden" name="delivery_boy_id" value="{{ $delivery_boy_info->user_id }}">
                <input type="text" class="form-control" value="{{ $delivery_boy_info->user->name }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-5 col-from-label">{{ translate('Payable Earning') }}</label>
            <div class="col-md-7">
                <input type="text" class="form-control" value="{{ $delivery_boy_info->total_earning }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-5 col-from-label">{{ translate('Paid Amount') }}</label>
            <div class="col-md-7">
                <input type="number" step="0.01" min="0" max="{{ $delivery_boy_info->total_earning }}"
                    class="form-control" name="paid_amount" required>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-primary">{{ translate('Pay') }}</button>
        <button type="button" class="btn btn-light" data-dismiss="modal">{{ translate('Cancel') }}</button>
    </div>
</form>
