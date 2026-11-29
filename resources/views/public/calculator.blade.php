@extends('layouts.public')

@section('title','Landed Cost Calculator')

@section('content')
@php
    $calculatorRates = \App\Models\FreightRate::where('is_active', true)
        ->get(['destination_port_id', 'shipping_method', 'freight_usd', 'insurance_percent'])
        ->toArray();
@endphp
<div class="container-main">
    <div class="page-header">
        <div>
            <h1>Landed-cost calculator</h1>
            <p>Estimate vehicle, freight and insurance totals</p>
        </div>
    </div>

    <div class="detail-grid">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="vehicle">Vehicle</label>
                    <select id="vehicle" class="form-select">
                        <option value="0">Select vehicle</option>
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->price_usd }}">{{ $vehicle->make }} {{ $vehicle->model }} — USD {{ number_format($vehicle->price_usd) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="country">Destination country</label>
                    <select id="country" class="form-select">
                        <option value="">Select country</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" data-notes="{{ $country->import_notes }}">{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="port">Port</label>
                    <select id="port" class="form-select">
                        <option value="">Select port</option>
                        @foreach($countries as $country)
                            @foreach($country->ports as $port)
                                <option value="{{ $port->id }}" data-country="{{ $country->id }}">{{ $port->name }} ({{ $country->name }})</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label" for="shipping">Shipping</label>
                        <select id="shipping" class="form-select">
                            <option value="roro">RoRo</option>
                            <option value="container">Container</option>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="incoterm">Incoterm</label>
                        <select id="incoterm" class="form-select">
                            <option value="FOB">FOB</option>
                            <option value="CIF">CIF</option>
                        </select>
                    </div>
                </div>

                <div class="alert alert-light" id="notes">Select a country to view import notes.</div>
                <small>Import duties, taxes, and port handling vary by country and are not included.</small>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="section-title">Estimate</h2>
                <table class="spec-table">
                    <tr><td>Vehicle</td><td id="vehicleUsd"></td></tr>
                    <tr><td>Freight</td><td id="freightUsd"></td></tr>
                    <tr><td>Insurance</td><td id="insuranceUsd"></td></tr>
                    <tr><td><strong>Total</strong></td><td><strong id="totalUsd"></strong><br><span id="totalUgx"></span></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const exchangeRate = {{ (float) \App\Support\Money::rate() }};
const freightRates = @json($calculatorRates);

function formatUsd(amount) {
    return 'USD ' + Number(amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function calculateLandedCost() {
    const vehicle = Number(document.getElementById('vehicle').value);
    const port = Number(document.getElementById('port').value);
    const shipping = document.getElementById('shipping').value;
    const incoterm = document.getElementById('incoterm').value;
    const matchingRate = freightRates.find(function (rate) {
        return Number(rate.destination_port_id) === port && rate.shipping_method === shipping;
    });

    const freight = matchingRate ? Number(matchingRate.freight_usd) : 1200;
    const insurancePercent = matchingRate ? Number(matchingRate.insurance_percent) : 3;
    const insurance = incoterm === 'CIF' ? vehicle * (insurancePercent / 100) : 0;
    const total = vehicle + freight + insurance;

    document.getElementById('vehicleUsd').textContent = formatUsd(vehicle);
    document.getElementById('freightUsd').textContent = formatUsd(freight);
    document.getElementById('insuranceUsd').textContent = formatUsd(insurance);
    document.getElementById('totalUsd').textContent = formatUsd(total);
    document.getElementById('totalUgx').textContent = 'UGX ' + Math.round(total * exchangeRate).toLocaleString('en-US');
}

['vehicle', 'port', 'shipping', 'incoterm'].forEach(function (id) {
    document.getElementById(id).addEventListener('change', calculateLandedCost);
});

document.getElementById('country').addEventListener('change', function () {
    document.getElementById('notes').textContent = this.selectedOptions[0].dataset.notes || 'Import notes unavailable.';
    const countryId = this.value;
    Array.from(document.getElementById('port').options).forEach(function (option) {
        if (!option.value) return;
        option.hidden = option.dataset.country !== countryId;
    });
});

calculateLandedCost();
</script>
@endpush
