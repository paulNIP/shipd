@extends('seller.layouts.app')

@section('panel_content')
    <div class="col-lg-8 mx-auto px-0">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Edit Pickup Location') }}</h5>
            </div>
            <form action="{{ route('seller.pickup-points.update', $pickup_point->id) }}" method="POST">
                @csrf
                @include('seller.pickup_points.form')
            </form>
        </div>
    </div>
@endsection
