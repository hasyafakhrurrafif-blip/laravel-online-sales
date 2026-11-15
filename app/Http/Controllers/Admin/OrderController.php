<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::with('user')->latest('ordered_at');
        
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('recipient_name', 'like', "%{$q}%");
            });
        }
        
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(10)->withQueryString()
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'validator', 'items']);
        return view('admin.orders.show', compact('order'));
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->status === 'pending', 400);

        $order->update([
            'status' => 'confirmed',
            'validated_by' => $request->user()->id,
            'validated_at' => now(),
        ]);

        return back()->with('success', 'Pesanan berhasil dikonfirmasi.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'status' => 'required|in:processed,shipped,completed'
        ]);

        $order->update([
            'status' => $request->string('status')->toString()
        ]);

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless(in_array($order->status, ['pending', 'confirmed']), 400);

        DB::transaction(function () use ($order, $request) {
            $order->update(['status' => 'cancelled']);

            foreach ($order->items as $item) {
                $product = $item->product;
                if ($product) {
                    $product->increment('stock', $item->quantity);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'user_id' => $request->user()->id,
                        'type' => 'IN',
                        'quantity' => $item->quantity,
                        'reference' => $order->code,
                        'note' => 'Pembatalan pesanan',
                        'movement_at' => now(),
                    ]);
                }
            }
        });

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok dikembalikan.');
    }
}
