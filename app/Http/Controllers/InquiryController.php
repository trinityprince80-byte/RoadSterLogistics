<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(){ $inquiries=\App\Models\Inquiry::with(['vehicle','assignee'])->latest()->paginate(15); return view('inquiries.index',compact('inquiries')); }
    public function show(\App\Models\Inquiry $inquiry){ $inquiry->load(['messages.user','vehicle','assignee']); return view('inquiries.show',compact('inquiry')); }
    public function reply(\Illuminate\Http\Request $request,\App\Models\Inquiry $inquiry){
        $request->validate(['body'=>'required|max:2000','status'=>'nullable|in:open,in_progress,closed']);
        \App\Models\InquiryMessage::create(['inquiry_id'=>$inquiry->id,'user_id'=>\Illuminate\Support\Facades\Auth::id(),'body'=>$request->body]);
        $inquiry->update(['status'=>$request->status??$inquiry->status]);
        if($inquiry->user_id) \App\Models\NotificationLog::create(['user_id'=>$inquiry->user_id,'channel'=>'log','subject'=>'Inquiry reply','body'=>'A RoadSter sales representative replied to your inquiry.','related_type'=>'Inquiry','related_id'=>$inquiry->id,'sent_at'=>now()]);
        return back()->with('success','Reply sent.');
    }
}
