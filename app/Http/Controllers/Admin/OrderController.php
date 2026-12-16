<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Services\StockService;
use App\Support\MailSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::withCount('items')
            ->with(['items.variant'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('order_number', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
            ))
            ->latest()->paginate(10)->withQueryString();

        return view('pages.admin.orders.index', ['title' => 'Orders', 'orders' => $orders]);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'items.variant']);

        return view('pages.admin.orders.show', ['title' => 'Order ' . $order->order_number, 'order' => $order]);
    }

    public function update(Request $request, Order $order, StockService $stock)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ]);

        if ($order->status === 'cancelled') {
            return back()->with('error', 'A cancelled order cannot be changed.');
        }

        if (
            $data['status'] !== 'cancelled'
            && in_array($data['status'], ['confirmed', 'shipped', 'delivered'], true)
            && $order->payment_status === 'pending'
            && $order->payment_method !== 'cod'
        ) {
            return back()->with('error', 'This order cannot be confirmed or dispatched until its Razorpay payment is verified.');
        }

        if ($data['status'] === 'cancelled') {
            DB::transaction(function () use ($order, $stock) {
                // Restore stock only if it was deducted after payment (or for legacy COD orders).
                // Variant orders give stock back to the exact variant (colour) that was ordered.
                $stockWasDeducted = $order->payment_status === 'paid'
                    || ($order->payment_method === 'cod' && ((float) $order->cod_confirmation_fee <= 0 || in_array($order->payment_status, ['partially_paid', 'paid'], true)));
                if ($stockWasDeducted) {
                    $stock->restore($order->items()->get());
                }
                $order->update(['status' => 'cancelled']);
            });

            AdminNotification::notifyAdmin(
                'order_cancelled',
                'Order ' . $order->order_number . ' Cancelled',
                'Order cancelled by admin. Stock restored.',
                '/admin/orders/' . $order->id
            );

            // tell the customer by email
            MailSender::send($order->email ?: $order->user?->email, new OrderStatusMail($order->fresh(['items.product', 'items.variant', 'user']), 'cancelled'));

            return back()->with('success', 'Order cancelled and stock restored.');
        }

        $oldStatus = $order->status;
        $order->update(['status' => $data['status']]);

        // Only notify when status actually changed
        if ($oldStatus !== $data['status']) {
            // tell the customer by email (confirmed / shipped / delivered)
            if (in_array($data['status'], OrderStatusMail::notifiable(), true)) {
                MailSender::send($order->email ?: $order->user?->email, new OrderStatusMail($order->fresh(['items.product', 'items.variant', 'user']), $data['status']));
            }

            if ($data['status'] === 'shipped') {
                AdminNotification::notifyAdmin(
                    'order_shipped',
                    'Order ' . $order->order_number . ' Shipped',
                    'Order marked as shipped.',
                    '/admin/orders/' . $order->id
                );
            }

            if ($data['status'] === 'delivered') {
                AdminNotification::notifyAdmin(
                    'order_delivered',
                    'Order ' . $order->order_number . ' Delivered',
                    'Order marked as delivered.',
                    '/admin/orders/' . $order->id
                );
            }

            if ($data['status'] === 'processing') {
                AdminNotification::notifyAdmin(
                    'order_placed',
                    'Order ' . $order->order_number . ' Processing',
                    'Order moved to processing.',
                    '/admin/orders/' . $order->id
                );
            }
        }

        return back()->with('success', 'Order status updated.');
    }
    public function invoice(Order $order)
    {
        $order->load(['items.product', 'items.variant']);
        return view('pages.admin.orders.invoice', compact('order'));
    }

    public function label(Order $order)
    {
        $order->load(['items.product', 'items.variant']);
        return view('pages.admin.orders.label', compact('order'));
    }
    public function destroy(Order $order)
    {
        if ($order->status !== 'cancelled') {
            return back()->with('error', 'Only cancelled orders can be deleted. Cancel the order first.');
        }

        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted.');
    }
}