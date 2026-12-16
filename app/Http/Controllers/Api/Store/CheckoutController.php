<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmedMail;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\StockService;
use App\Support\MailSender;
use App\Models\Setting;
use App\Support\StorePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutController extends Controller
{
    /** Data for the checkout page. */
    public function show(Request $request, CartService $cart)
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Your cart is empty.', 'empty' => true], 422);
        }

        $user = $request->user();
        $saved = $user ? $user->addresses()->orderByDesc('is_default')->latest()->get() : collect();
        $default = $saved->firstWhere('is_default', true) ?? $saved->first();
        $setting = Setting::current();
        $totals = $cart->totals($items);

        return response()->json([
            'items' => $items->map(fn ($i) => StorePresenter::cartItem($i))->values()->all(),
            'subtotal' => $totals['subtotal'],
            'shipping' => $totals['shipping'],
            'free_shipping_min' => (float) $setting->free_shipping_min,
            'shipping_fee' => (float) $setting->shipping_fee,
            'online_percent' => (float) $setting->online_discount_percent,
            'online_percent_label' => StorePresenter::percentLabel($setting->online_discount_percent),
            'cod_fee' => (float) $setting->cod_confirmation_fee,
            'saved_addresses' => $saved->map(fn ($a) => StorePresenter::address($a))->values()->all(),
            'default_address_id' => $default?->id,
            'user' => $user ? ['name' => $user->name, 'email' => $user->email] : null,
        ]);
    }

    /** Create the order. COD without fee finishes here; otherwise Razorpay is needed. */
    public function place(Request $request, CartService $cart, StockService $stock)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'post_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,razorpay'],
            'save_address' => ['nullable', 'boolean'],
            'saved_address_id' => ['nullable', 'integer'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'pincode.digits' => 'Pincode must be 6 digits.',
        ]);

        $codFee = (float) Setting::current()->cod_confirmation_fee;
        $needsRazorpay = $data['payment_method'] === 'razorpay'
            || ($data['payment_method'] === 'cod' && $codFee > 0);

        if ($needsRazorpay && (
            ! config('services.razorpay.key_id')
            || ! config('services.razorpay.key_secret')
        )) {
            throw ValidationException::withMessages([
                'payment_method' => 'Razorpay is not configured. Please contact the store before placing this order.',
            ]);
        }

        $order = DB::transaction(function () use ($data, $cart, $codFee) {
            $items = $cart->items();

            if ($items->isEmpty()) {
                return null;
            }

            $products = Product::whereIn('id', $items->pluck('product.id')->unique()->all())
                ->lockForUpdate()->get()->keyBy('id');

            $variants = ProductVariant::whereIn('id', $items->pluck('variant_id')->filter()->unique()->all())
                ->lockForUpdate()->get()->keyBy('id');

            foreach ($items->groupBy(
                fn ($item) => $item->variant_id ? 'v' . $item->variant_id : 'p' . $item->product->id
            ) as $rows) {
                $need = (int) $rows->sum('qty');
                $first = $rows->first();

                $have = $first->variant_id
                    ? (int) ($variants->get($first->variant_id)?->stock ?? 0)
                    : (int) ($products->get($first->product->id)?->stock ?? 0);

                if ($have < $need) {
                    throw ValidationException::withMessages([
                        'cart' => 'A product or selected option no longer has enough stock. Please update your cart.',
                    ]);
                }
            }

            $totals = $cart->totals($items, $data['payment_method']);

            if ($data['payment_method'] === 'cod' && $codFee > 0 && (float) $totals['total'] < $codFee) {
                throw ValidationException::withMessages([
                    'payment_method' => 'The order total must be at least ₹' . number_format($codFee, 2) . ' to use Cash on Delivery.',
                ]);
            }

            $orderData = collect($data)
                ->except(['payment_method', 'save_address', 'saved_address_id'])
                ->all();

            $order = Order::create($orderData + $totals + [
                'order_number' => $this->makeNumber(),
                'user_id' => auth()->id(),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'cod_confirmation_fee' => $data['payment_method'] === 'cod' ? $codFee : 0,
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product->id,
                    'name' => $item->product->name,
                    'sku' => $item->sku,
                    'color' => $item->color,
                    'variant_id' => $item->variant_id,
                    'variant_name' => $item->variant_name ?? $item->color,
                    'variant_image' => $item->variant_image,
                    'unit' => $item->product->unit_label,
                    'price' => $item->unit_price,
                    'qty' => $item->qty,
                    'line_total' => $item->line_total,
                ]);
            }

            return $order;
        });

        if (! $order) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        // Save the address to the customer's account when asked (or when it is their first one).
        if (auth()->check()) {
            $user = auth()->user();
            $shouldSave = ! empty($data['save_address']) || ! $user->addresses()->exists();

            if ($shouldSave) {
                $exists = $user->addresses()->where([
                    ['name', $data['name']],
                    ['phone', $data['phone']],
                    ['address', $data['address']],
                    ['pincode', $data['pincode']],
                ])->exists();

                if (! $exists) {
                    $isFirst = ! $user->addresses()->exists();

                    if ($isFirst) {
                        $user->addresses()->update(['is_default' => false]);
                    }

                    $user->addresses()->create([
                        'label' => 'Home',
                        'name' => $data['name'],
                        'phone' => $data['phone'],
                        'address' => $data['address'],
                        'post_name' => $data['post_name'],
                        'city' => $data['city'],
                        'state' => $data['state'],
                        'pincode' => $data['pincode'],
                        'is_default' => $isFirst,
                    ]);
                }
            }
        }

        // CASE 1: COD with no confirmation fee — nothing to pay now.
        if ($order->payment_method === 'cod' && (float) $order->cod_confirmation_fee <= 0) {
            DB::transaction(function () use ($order, $stock) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'confirmed') {
                    $stock->deduct(
                        $locked->items()->get(),
                        'Insufficient stock. Please contact the store.',
                        'stock'
                    );

                    $locked->update(['payment_status' => 'pending', 'status' => 'confirmed']);
                }
            });

            AdminNotification::notifyAdmin(
                'order_placed',
                'New COD Order ' . $order->order_number,
                'COD order placed by ' . $order->name,
                '/admin/orders/' . $order->id
            );

            $cart->clear();
            session()->forget('pending_payment_order');
            session(['last_order' => $order->order_number]);

            $this->sendConfirmation($order);

            return response()->json(['status' => 'success', 'order_number' => $order->order_number]);
        }

        // CASE 2 & 3: collect the COD fee, or the full online amount, with Razorpay.
        try {
            $paymentAmount = $order->payment_method === 'cod'
                ? (float) $order->cod_confirmation_fee
                : (float) $order->total;

            $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => (int) round($paymentAmount * 100),
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'notes' => [
                        'store_order_number' => $order->order_number,
                        'payment_type' => $order->payment_method === 'cod' ? 'cod_confirmation_fee' : 'full_order_payment',
                    ],
                ]);

            if (! $response->successful() || ! $response->json('id')) {
                throw new \RuntimeException('Razorpay could not create a payment order.');
            }

            $order->update(['razorpay_order_id' => $response->json('id')]);
            session(['pending_payment_order' => $order->order_number]);

            return response()->json(['status' => 'payment', 'order_number' => $order->order_number]);
        } catch (Throwable $e) {
            report($e);

            DB::transaction(function () use ($order) {
                $order->items()->delete();
                $order->delete();
            });

            session()->forget('pending_payment_order');

            return response()->json(['message' => 'Unable to start Razorpay payment. Please try again.'], 422);
        }
    }

    /** Data for the "Pay securely" page (rebuilt from the session so a refresh is safe). */
    public function payment()
    {
        $number = session('pending_payment_order');

        $order = $number
            ? Order::where('order_number', $number)->whereIn('payment_method', ['razorpay', 'cod'])->first()
            : null;

        if (! $order || ! $order->razorpay_order_id) {
            return response()->json(['message' => 'No payment is pending.', 'none' => true], 404);
        }

        $isCod = $order->payment_method === 'cod';
        $amount = $isCod ? (float) $order->cod_confirmation_fee : (float) $order->total;

        return response()->json([
            'order_number' => $order->order_number,
            'is_cod' => $isCod,
            'amount' => $amount,
            'amount_paise' => (int) round($amount * 100),
            'cod_balance' => (float) $order->cod_balance,
            'key' => config('services.razorpay.key_id'),
            'razorpay_order_id' => $order->razorpay_order_id,
            'store_name' => Setting::current()->site_name,
            'description' => ($isCod ? 'COD confirmation fee for order ' : 'Order ') . $order->order_number,
            'prefill' => ['name' => $order->name, 'email' => $order->email, 'contact' => $order->phone],
        ]);
    }

    public function verifyPayment(Request $request, CartService $cart, StockService $stock)
    {
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        $number = session('pending_payment_order');
        $order = Order::with('items')->where('order_number', $number)->whereIn('payment_method', ['razorpay', 'cod'])->firstOrFail();
        abort_unless(hash_equals((string) $order->razorpay_order_id, $data['razorpay_order_id']), 403);

        $expected = hash_hmac('sha256', $order->razorpay_order_id . '|' . $data['razorpay_payment_id'], config('services.razorpay.key_secret'));
        $expectedAmount = $order->payment_method === 'cod' ? (float) $order->cod_confirmation_fee : (float) $order->total;
        $expectedAmountPaise = (int) round($expectedAmount * 100);

        if (! hash_equals($expected, $data['razorpay_signature'])) {
            return response()->json(['message' => 'Payment verification failed. No order confirmation was made.'], 422);
        }

        $paymentResponse = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->timeout(20)->get('https://api.razorpay.com/v1/payments/' . $data['razorpay_payment_id']);

        if (! $paymentResponse->successful()) {
            return response()->json(['message' => 'Could not confirm payment with Razorpay. Please contact the store before retrying.'], 503);
        }

        $payment = $paymentResponse->json();

        if (($payment['order_id'] ?? null) !== $order->razorpay_order_id || (int) ($payment['amount'] ?? 0) !== $expectedAmountPaise || ($payment['currency'] ?? null) !== 'INR') {
            return response()->json(['message' => 'Payment details do not match this order.'], 422);
        }

        if (($payment['status'] ?? null) === 'authorized') {
            $capture = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()->asJson()->timeout(20)->post('https://api.razorpay.com/v1/payments/' . $data['razorpay_payment_id'] . '/capture', [
                    'amount' => $expectedAmountPaise, 'currency' => 'INR',
                ]);

            if (! $capture->successful() || $capture->json('status') !== 'captured') {
                return response()->json(['message' => 'Payment is authorised but not yet captured. Please contact the store for confirmation.'], 409);
            }

            $payment = $capture->json();
        }

        if (($payment['status'] ?? null) !== 'captured') {
            return response()->json(['message' => 'Razorpay has not marked this payment as captured.'], 422);
        }

        $settledNow = DB::transaction(function () use ($order, $data, $stock) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $alreadySettled = $locked->payment_method === 'cod'
                ? in_array($locked->payment_status, ['partially_paid', 'paid'], true)
                : $locked->payment_status === 'paid';

            if ($alreadySettled) {
                return false;
            }

            $lines = $locked->items()->get();
            $stock->deduct($lines, 'Payment was received, but stock needs manual review. Please contact the store.', 'stock');
            $locked->update([
                'payment_status' => $locked->payment_method === 'cod' ? 'partially_paid' : 'paid',
                'razorpay_payment_id' => $data['razorpay_payment_id'],
                'cod_confirmation_paid_at' => $locked->payment_method === 'cod' ? now() : null,
                'status' => 'confirmed',
            ]);

            return true;
        });

        if ($settledNow) {
            $isCod = $order->payment_method === 'cod';

            AdminNotification::notifyAdmin(
                'order_placed',
                'New Order ' . $order->order_number,
                ($isCod
                    ? 'COD order confirmed after Rs.' . number_format($order->cod_confirmation_fee, 2) . ' fee'
                    : 'Online order of Rs.' . number_format($order->total) . ($order->discount > 0 ? ' (after Rs.' . number_format($order->discount) . ' online discount)' : '')
                ) . ' by ' . $order->name,
                '/admin/orders/' . $order->id
            );
            AdminNotification::notifyAdmin(
                'payment',
                ($isCod ? 'COD Confirmation Fee Received — ' : 'Payment Received — ') . $order->order_number,
                'Rs.' . number_format($expectedAmountPaise / 100, 2) . ' received via Razorpay',
                '/admin/orders/' . $order->id
            );

            $this->sendConfirmation($order);
        }

        $cart->clear();
        session()->forget('pending_payment_order');
        session(['last_order' => $order->order_number]);

        return response()->json(['order_number' => $order->order_number]);
    }

    public function success(string $number)
    {
        abort_unless(session('last_order') === $number, 404);

        $order = Order::with(['items.product', 'items.variant'])->where('order_number', $number)->firstOrFail();

        return response()->json([
            'order' => StorePresenter::order($order),
            'wa_text' => $this->whatsappText($order),
            'wa_number' => preg_replace('/\D/', '', (string) Setting::current()->whatsapp),
        ]);
    }

    private function whatsappText(Order $order): string
    {
        $items = $order->items->map(fn ($i) => $i->qty . ' x ' . $i->display_name . ($i->variant_label ? ' (' . $i->variant_label . ')' : ''))->implode(', ');

        return 'Hi, I placed order ' . $order->order_number . ' (total ₹' . number_format($order->total, 2) . '). Name: ' . $order->name . '. Items: ' . $items . '.';
    }

    /** Order confirmation email (never breaks checkout if the mail server is down). */
    private function sendConfirmation(Order $order): void
    {
        $order = $order->fresh(['items.product', 'items.variant', 'user']);

        MailSender::send($order->email ?: $order->user?->email, new OrderConfirmedMail($order));
    }

    private function makeNumber(): string
    {
        $prefix = trim((string) Setting::current()->order_prefix) ?: 'JSS';

        do {
            $number = $prefix . '-' . now()->format('ymd') . '-' . random_int(1000, 9999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
