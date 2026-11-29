@extends('layouts.public')

@section('title', $vehicle->year.' '.$vehicle->make.' '.$vehicle->model)

@section('content')
<div class="container-main">
    <div class="detail-grid">
        <div>
            @php($primaryImage = $vehicle->images->first())
            <img class="gallery-main" id="mainImage"
                 src="{{ $primaryImage ? $primaryImage->url : asset('images/placeholder.svg') }}"
                 alt="{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}">

            @if($vehicle->images->isNotEmpty())
                <div class="d-flex gap-2 mt-2">
                    @foreach($vehicle->images as $image)
                        <button class="border-0 p-0" type="button" aria-label="View vehicle photo"
                                onclick="document.getElementById('mainImage').src=this.querySelector('img').src">
                            <img src="{{ $image->url }}"
                                 style="width:80px;height:60px;object-fit:cover;border-radius:6px"
                                 alt="Vehicle photo">
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="card mt-3">
                <div class="card-body">
                    <h2 class="section-title">Specifications</h2>
                    <table class="spec-table">
                        <tr><td>Chassis</td><td><strong>{{ $vehicle->chassis_number }}</strong></td></tr>
                        <tr><td>Year / Grade</td><td>{{ $vehicle->year }} / {{ $vehicle->grade }}</td></tr>
                        <tr><td>Mileage</td><td>{{ number_format($vehicle->mileage_km) }} km</td></tr>
                        <tr><td>Transmission / Fuel</td><td>{{ $vehicle->transmission }} / {{ $vehicle->fuel_type }}</td></tr>
                        <tr><td>Drive / Engine</td><td>{{ $vehicle->drive_type }} / {{ $vehicle->engine_cc }} cc</td></tr>
                        <tr><td>Origin port</td><td>{{ $vehicle->port_of_origin }}</td></tr>
                    </table>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <h2 class="section-title">Auction &amp; inspection notes</h2>
                    <p>{{ $vehicle->auction_notes ?: 'Inspection information is available from our sales team.' }}</p>
                    @if($vehicle->inspection_sheet_path)
                        <a href="{{ route('inspection.download', $vehicle) }}">Download inspection sheet</a>
                    @endif
                </div>
            </div>
        </div>

        <aside>
            <div class="card">
                <div class="card-body">
                    <h1 style="font-size:24px">{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}</h1>
                    <span class="badge-status badge-{{ $vehicle->status === 'available' ? 'green' : 'amber' }}">
                        {{ ucfirst($vehicle->status) }}
                    </span>
                    <div class="mt-3"><x-money :amount="$vehicle->price_usd" /></div>

                    @auth
                        @if($vehicle->status === 'available')
                            <form method="POST" action="{{ route('orders.reserve', $vehicle) }}" class="mt-3">
                                @csrf
                                <label class="form-label" for="destination_port_id">Destination port</label>
                                <select class="form-select mb-2" id="destination_port_id" name="destination_port_id" required>
                                    <option value="">Select destination port</option>
                                    @foreach($countries as $country)
                                        @foreach($country->ports as $port)
                                            <option value="{{ $port->id }}">{{ $country->name }} — {{ $port->name }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                                <label class="form-label" for="shipping_method">Shipping method</label>
                                <select class="form-select mb-2" id="shipping_method" name="shipping_method">
                                    <option value="roro">RoRo</option>
                                    <option value="container">Container</option>
                                </select>
                                <label class="form-label" for="incoterm">Incoterm</label>
                                <select class="form-select mb-2" id="incoterm" name="incoterm">
                                    <option value="FOB">FOB</option>
                                    <option value="CIF">CIF</option>
                                </select>
                                <button class="btn-primary-road w-100" type="submit">Reserve this car</button>
                            </form>
                        @else
                            <div class="alert alert-light mt-3">This vehicle is not currently available to reserve.</div>
                        @endif

                        <form method="POST" action="{{ route('watchlist.toggle', $vehicle) }}" class="mt-2">
                            @csrf
                            <button class="btn btn-outline-secondary w-100" type="submit">
                                <i class="bi bi-heart"></i> Add to watchlist
                            </button>
                        </form>
                    @else
                        <a class="btn-primary-road d-block text-center mt-3" href="{{ route('login') }}">Login to reserve</a>
                    @endauth
                </div>
            </div>
        </aside>
    </div>

    <div class="card mt-4">
        <div class="card-body">
            <h2 class="section-title">Ask a question</h2>
            <form method="POST" action="{{ route('vehicle.inquiry', $vehicle) }}">
                @csrf
                <div class="row g-2">
                    <div class="col-md-4"><input class="form-control" name="name" placeholder="Name" required></div>
                    <div class="col-md-4"><input class="form-control" name="email" type="email" placeholder="Email" required></div>
                    <div class="col-md-4"><input class="form-control" name="phone" placeholder="Phone"></div>
                    <div class="col-12"><textarea class="form-control" name="message" placeholder="How can we help?" required></textarea></div>
                    <div class="col-12"><button class="btn-primary-road" type="submit">Send inquiry</button></div>
                </div>
            </form>
        </div>
    </div>

    @if($similar->isNotEmpty())
        <h2 class="section-title mt-4">Similar vehicles</h2>
        <div class="vehicle-grid mt-2">
            @foreach($similar as $item)
                @php($similarImage = $item->images->first())
                <article class="vehicle-card">
                    <a href="{{ route('vehicle.show', $item) }}">
                        <img src="{{ $similarImage ? $similarImage->url : asset('images/placeholder.svg') }}"
                             alt="{{ $item->make }} {{ $item->model }}">
                        <div class="vehicle-card-body">
                            <strong>{{ $item->make }} {{ $item->model }}</strong>
                            <x-money :amount="$item->price_usd" />
                        </div>
                    </a>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
