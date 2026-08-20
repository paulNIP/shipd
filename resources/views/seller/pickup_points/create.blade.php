@extends('seller.layouts.app')

@section('panel_content')
    <div class="col-lg-8 mx-auto px-0">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Add New Pickup Location') }}</h5>
            </div>
            <form action="{{ route('seller.pickup-points.store') }}" method="POST">
                @csrf
                @include('seller.pickup_points.form', ['pickup_point' => null])
            </form>
        </div>
    </div>
@endsection
