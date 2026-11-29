<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(){
        $user=\Illuminate\Support\Facades\Auth::user();
        $vehicleBase=\App\Models\Vehicle::query();
        $data=[
            'vehicles'=>$vehicleBase->count(),'activeOrders'=>\App\Models\Order::whereIn('order_status',['reserved','pending_payment','paid','shipping'])->count(),
            'pendingPayments'=>\App\Models\Payment::where('status','pending')->count(),'orders'=>\App\Models\Order::with(['buyer','vehicle','port'])->latest()->take(8)->get(),
            'shipments'=>\App\Models\Shipment::with('order')->whereNotNull('eta')->orderBy('eta')->take(8)->get(),
            'inquiries'=>\App\Models\Inquiry::with('vehicle','assignee')->latest()->take(8)->get(),
        ];
        return view('dashboards.'.$user->role,['data'=>$data,'user'=>$user]);
    }
}
