<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'blocked'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);

        $customers = User::query()
            ->where('utype', 'USR')
            ->withCount('orders')
            ->when(isset($filters['search']) && $filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn($query, $status) => $query->where('status', $status))
            ->orderBy('created_at', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')
            ->orderBy('id', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')
            ->paginate(12)
            ->withQueryString();

        return view('admin.customer', compact('customers'));
    }

    public function create(): View
    {
        return view('admin.customer-form', ['customer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCustomer($request);
        $customer = new User;
        $customer->fill($data);
        $customer->utype = 'USR';
        $customer->status = $data['status'];
        $customer->save();

        return redirect()->route('admin.customers')->with('success', 'Customer created successfully.');
    }

    public function edit(int $id): View
    {
        return view('admin.customer-form', ['customer' => $this->findCustomer($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $customer = $this->findCustomer($id);
        $data = $this->validateCustomer($request, $customer);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($customer->email !== $data['email']) {
            $customer->email_verified_at = null;
        }

        $customer->fill($data);
        $customer->status = $data['status'];
        $customer->save();

        return redirect()->route('admin.customers')->with('success', 'Customer updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($id) {
            $customer = User::where('utype', 'USR')->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($customer->orders()->exists()) {
                return false;
            }
            $customer->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('admin.customers')->withErrors(['customer' => 'Customers with orders cannot be deleted.']);
        }

        return redirect()->route('admin.customers')->with('success', 'Customer deleted permanently.');
    }

    private function findCustomer(int $id): User
    {
        return User::where('utype', 'USR')->findOrFail($id);
    }

    private function validateCustomer(Request $request, ?User $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($customer?->id)],
            'mobile' => ['required', 'string', 'digits_between:11,13', Rule::unique('users')->ignore($customer?->id)],
            'password' => [$customer ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'status' => ['required', Rule::in(['active', 'blocked'])],
        ]);
    }
}
