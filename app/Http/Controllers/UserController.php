<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $addresses = $user->addresses()->get()->keyBy('type');
        $orders = $user->orders()->latest('id')->paginate(12)->appends(['tab' => 'orders']);
        $tab = $request->query('tab', 'dashboard');
        $activeTab = in_array($tab, ['dashboard', 'orders', 'downloads', 'payment', 'address', 'details'], true)
            ? $tab : 'dashboard';

        return view('users.index', compact('user', 'addresses', 'orders', 'activeTab'));
    }
}
