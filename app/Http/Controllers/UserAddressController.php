<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAddressController extends Controller
{
    public function edit(Request $request, string $type): View
    {
        $address = $request->user()->addresses()->where('type', $type)->first();

        return view('users.address-edit', compact('address', 'type'));
    }

    public function update(AddressRequest $request, string $type): RedirectResponse
    {
        $address = $request->validated();
        $address['landmark'] ??= null;
        $request->user()->addresses()->updateOrCreate(['type' => $type], $address);

        return redirect()->route('users.index', ['tab' => 'address'])->with('address_success', ucfirst($type).' address saved.');
    }
}
