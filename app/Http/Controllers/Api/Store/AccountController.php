<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use App\Support\StorePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $orders = $user->orders()->with(['items.product', 'items.variant'])->latest()->take(5)->get();
        $addresses = $user->addresses()->latest()->get();

        return response()->json([
            'user' => StorePresenter::user($user),
            'orders' => $orders->map(fn ($o) => StorePresenter::order($o))->values()->all(),
            'addresses' => $addresses->map(fn ($a) => StorePresenter::address($a))->values()->all(),
            'total_orders' => $user->orders()->count(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => StorePresenter::user($user->fresh()),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return response()->json(['message' => 'Password changed successfully.']);
    }

    /* ------------------------- Addresses ------------------------- */

    private function addressRules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:2000'],
            'post_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    private function addressList(Request $request): array
    {
        return $request->user()->addresses()->latest()->get()
            ->map(fn ($a) => StorePresenter::address($a))->values()->all();
    }

    public function addresses(Request $request)
    {
        return response()->json(['addresses' => $this->addressList($request)]);
    }

    public function storeAddress(Request $request)
    {
        $validated = $request->validate($this->addressRules());
        $user = $request->user();

        DB::transaction(function () use ($user, $validated) {
            $makeDefault = ! empty($validated['is_default']) || ! $user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create([
                'label' => $validated['label'],
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'post_name' => $validated['post_name'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'is_default' => $makeDefault,
            ]);
        });

        return response()->json(['message' => 'Address saved successfully.', 'addresses' => $this->addressList($request)]);
    }

    public function updateAddress(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $validated = $request->validate($this->addressRules());
        $user = $request->user();

        DB::transaction(function () use ($user, $address, $validated) {
            $makeDefault = ! empty($validated['is_default']);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address->update([
                'label' => $validated['label'],
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'post_name' => $validated['post_name'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'is_default' => $makeDefault ? true : $address->is_default,
            ]);
        });

        return response()->json(['message' => 'Address updated successfully.', 'addresses' => $this->addressList($request)]);
    }

    public function setDefaultAddress(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $user = $request->user();

        DB::transaction(function () use ($user, $address) {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return response()->json(['message' => 'Default address updated.', 'addresses' => $this->addressList($request)]);
    }

    public function deleteAddress(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $wasDefault = $address->is_default;
        $user = $request->user();

        $address->delete();

        if ($wasDefault) {
            $next = $user->addresses()->latest()->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return response()->json(['message' => 'Address deleted successfully.', 'addresses' => $this->addressList($request)]);
    }

    /* --------------------------- Orders --------------------------- */

    public function orders(Request $request)
    {
        $page = $request->user()->orders()->with(['items.product', 'items.variant'])->latest()->paginate(10);

        return response()->json([
            'orders' => collect($page->items())->map(fn ($o) => StorePresenter::order($o))->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function showOrder(Request $request, string $number)
    {
        $order = $request->user()->orders()->with(['items.product', 'items.variant'])
            ->where('order_number', $number)->firstOrFail();

        return response()->json(['order' => StorePresenter::order($order)]);
    }

    private function authorizeAddress(Request $request, UserAddress $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }
}
