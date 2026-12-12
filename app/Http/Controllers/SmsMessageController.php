<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use Illuminate\Http\Request;

class SmsMessageController extends Controller
{
    public function index(Request $request)
    {
        $items = SmsMessage::with('customer:id,customer_code,full_name')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('sms.index', ['items' => $items, 'driver' => config('sgpa.sms.driver', 'log')]);
    }
}
