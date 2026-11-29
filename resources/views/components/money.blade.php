@php($m = \App\Support\Money::format($amount))
<span class="money-primary">{{ $m['primary'] }}</span>
@if($m['primary'] !== $m['ugx']) <span class="money-secondary">{{ $m['ugx'] }}</span>
@elseif($m['usd'] !== $m['ugx']) <span class="money-secondary">{{ $m['usd'] }}</span>
@endif
