<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title','RoadSter Logistics')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
<link href="{{ asset('css/logo.css') }}" rel="stylesheet">
<link href="{{ asset('css/marketplace.css') }}" rel="stylesheet">
</head>
<body>
<nav class="public-nav"><a class="brand" href="{{ route('home') }}" aria-label="RoadSter Logistics home"><img class="brand-logo" src="{{ asset('images/roadster-logo-tight.png') }}" alt="RoadSter Logistics"></a><div class="nav-links">
<a href="{{ route('home') }}">Home</a><a href="{{ route('stock') }}">Stock</a><a href="{{ route('calculator') }}">Calculator</a><a href="{{ route('track') }}">Track Order</a><a href="{{ route('contact') }}">Contact</a><a href="{{ Auth::check()?route('dashboard'):route('login') }}">{{ Auth::check()?'Account':'Login' }}</a>
</div><form method="POST" action="{{ route('currency') }}" class="currency-toggle">@csrf<button name="currency" value="UGX" class="{{ session('currency','UGX')==='UGX'?'active':'' }}">UGX</button><button name="currency" value="USD" class="{{ session('currency')==='USD'?'active':'' }}">USD</button></form></nav>
<main>@yield('content')</main>
<footer class="public-footer"><div><img class="footer-logo" src="{{ asset('images/roadster-logo-tight.png') }}" alt="RoadSter Logistics"><p>Plot 12 Kampala Road, Kampala, Uganda</p></div><div><a href="https://wa.me/256776256104" target="_blank"><i class="bi bi-whatsapp"></i> Chat with us</a><a href="{{ asset('images/vehicles/credits.txt') }}">Vehicle photo credits</a></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')</body></html>
