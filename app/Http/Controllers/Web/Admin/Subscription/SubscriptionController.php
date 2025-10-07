<?php

namespace App\Http\Controllers\Web\Admin\Subscription;

use App\Models\Subscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $subscriptions = Subscription::all();
        return view('admin.subscription.index', compact('subscriptions'));
    }

}