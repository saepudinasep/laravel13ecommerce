<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Coupon;

class CouponController extends Controller
{
    public function coupons()
    {
        $coupons = Coupon::orderBy('expiry_date', 'desc')->paginate(12);
        return view('admin.coupons', compact('coupons'));
    }

    public function coupon_add()
    {
        return view('admin.coupon-add');
    }

    public function coupon_store(Request $request)
    {
        $request->validate([
            'code' => 'required|unique:coupons,code',
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:0', $request->input('type') === 'percent' ? 'max:100' : 'max:99999999.99'],
            'cart_value' => 'required|numeric|min:0',
            'expiry_date' => 'required|date',
            'name' => 'nullable|string|max:120',
            'starts_at' => 'nullable|date|before_or_equal:expiry_date',
            'is_active' => 'nullable|boolean',
            'max_discount' => 'nullable|numeric|min:1|max:9999999999',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_per_user' => 'nullable|integer|min:1',
        ]);

        $coupon = new Coupon();
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->name = $request->name;
        $coupon->starts_at = $request->starts_at;
        $coupon->is_active = $request->boolean('is_active', true);
        $coupon->max_discount = $request->max_discount;
        $coupon->usage_limit = $request->usage_limit;
        $coupon->usage_per_user = $request->usage_per_user;
        $coupon->save();

        return redirect()->route('admin.coupons')->with('success', 'Coupon created successfully.');
    }
    public function coupon_edit($id)
    {
        $coupon = Coupon::findOrFail($id);
        return view('admin.coupon-edit', compact('coupon'));
    }

    public function coupon_update(Request $request, $id)
    {
        $request->validate([
            'code' => 'required|unique:coupons,code,' . $id,
            'type' => 'required|in:percent,fixed',
            'value' => ['required', 'numeric', 'min:0', $request->input('type') === 'percent' ? 'max:100' : 'max:99999999.99'],
            'cart_value' => 'required|numeric|min:0',
            'expiry_date' => 'required|date',
            'name' => 'nullable|string|max:120',
            'starts_at' => 'nullable|date|before_or_equal:expiry_date',
            'is_active' => 'nullable|boolean',
            'max_discount' => 'nullable|numeric|min:1|max:9999999999',
            'usage_limit' => 'nullable|integer|min:1',
            'usage_per_user' => 'nullable|integer|min:1',
        ]);

        $coupon = Coupon::findOrFail($id);
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->name = $request->name;
        $coupon->starts_at = $request->starts_at;
        $coupon->is_active = $request->boolean('is_active', true);
        $coupon->max_discount = $request->max_discount;
        $coupon->usage_limit = $request->usage_limit;
        $coupon->usage_per_user = $request->usage_per_user;
        $coupon->save();

        return redirect()->route('admin.coupons')->with('success', 'Coupon updated successfully.');
    }

    public function coupon_delete($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();
        return redirect()->route('admin.coupons')->with('success', 'Coupon deleted successfully.');
    }
}
