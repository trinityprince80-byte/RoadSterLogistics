@extends('layouts.public')

@section('title','RoadSter Logistics | Japanese Used Cars')

@section('content')
<section class="hero hero-with-image">
    <div class="hero-copy">
        <span class="hero-eyebrow"><i class="bi bi-globe-asia-australia"></i> Japan to East Africa</span>
        <h1>Japanese quality.<br>East African confidence.</h1>
        <p>Find your next vehicle, get a clear shipping estimate, and follow every step to delivery.</p>
        <form class="hero-search" action="{{ route('stock') }}">
            <input name="make" placeholder="Make">
            <input name="model" placeholder="Model">
            <input name="price_max" type="number" placeholder="Max USD">
            <button class="btn-primary-road">Search stock</button>
        </form>
        <div class="hero-highlights">
            <span><i class="bi bi-check-circle-fill"></i> Inspected stock</span>
            <span><i class="bi bi-calculator-fill"></i> Clear landed costs</span>
            <span><i class="bi bi-truck"></i> Shipment tracking</span>
        </div>
    </div>
    @if($heroVehicle && $heroVehicle->images->isNotEmpty())
        @php($heroImage = $heroVehicle->images->first())
        <a class="hero-vehicle" href="{{ route('vehicle.show',$heroVehicle) }}">
            <img src="{{ $heroImage->url }}" alt="{{ $heroVehicle->year }} {{ $heroVehicle->make }} {{ $heroVehicle->model }}">
            <span class="hero-vehicle-caption"><span>Featured arrival</span><strong>{{ $heroVehicle->year }} {{ $heroVehicle->make }} {{ $heroVehicle->model }}</strong></span>
        </a>
    @endif
</section>

<section class="container-main home-section">
    <div class="section-heading">
        <div><span class="eyebrow">Handpicked for you</span><h2>Featured vehicles</h2></div>
        <a href="{{ route('stock') }}">Browse all stock <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="vehicle-grid mt-3">
        @forelse($featured as $vehicle)
            @php($cardImage = $vehicle->images->first())
            <article class="vehicle-card">
                <a href="{{ route('vehicle.show',$vehicle) }}">
                    <div class="vehicle-image-wrap">
                        <img src="{{ $cardImage ? $cardImage->url : asset('images/placeholder.svg') }}"
                             alt="{{ $vehicle->year }} {{ $vehicle->make }} {{ $vehicle->model }}" loading="lazy">
                        <span class="vehicle-image-badge">{{ ucfirst($vehicle->status) }}</span>
                    </div>
                    <div class="vehicle-card-body">
                        <span class="vehicle-card-meta">{{ $vehicle->year }} · {{ number_format($vehicle->mileage_km) }} km</span>
                        <strong>{{ $vehicle->make }} {{ $vehicle->model }}</strong>
                        <x-money :amount="$vehicle->price_usd"/>
                    </div>
                </a>
            </article>
        @empty
            <div class="empty-state">No featured vehicles yet.</div>
        @endforelse
    </div>
</section>

<section class="home-process">
    <div class="container-main">
        <div class="section-heading"><div><span class="eyebrow">Simple from start to finish</span><h2>How it works</h2></div></div>
        <div class="process-grid">
            @foreach([
                ['browse.svg','01','Choose','Browse inspected Japanese stock and find the right vehicle.'],
                ['reserve.svg','02','Reserve','Select your destination and reserve the vehicle securely.'],
                ['payment.svg','03','Pay','Submit payment proof for manual finance verification.'],
                ['shipping.svg','04','Track','Follow shipping milestones through to delivery.'],
            ] as $step)
                <article class="process-card">
                    <img src="{{ asset('images/process/'.$step[0]) }}" alt="" loading="lazy">
                    <span>{{ $step[1] }}</span><h3>{{ $step[2] }}</h3><p>{{ $step[3] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="container-main home-section">
    <div class="section-heading"><div><span class="eyebrow">Across the region</span><h2>Destinations we serve</h2></div></div>
    <div class="destination-grid">
        @foreach([
            ['uganda.svg','Uganda','Mombasa or Dar es Salaam · Kampala delivery'],
            ['kenya.svg','Kenya','Mombasa port'],
            ['tanzania.svg','Tanzania','Dar es Salaam port'],
            ['rwanda.svg','Rwanda','Regional transit options'],
            ['zambia.svg','Zambia','Regional transit options'],
        ] as $destination)
            <article class="destination-card">
                <img src="{{ asset('images/destinations/'.$destination[0]) }}" alt="" loading="lazy">
                <div><strong>{{ $destination[1] }}</strong><span>{{ $destination[2] }}</span></div>
            </article>
        @endforeach
    </div>
</section>
@endsection
