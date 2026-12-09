<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Event;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function active()
    {
        $event = Event::query()
            ->acceptingRegistrations()
            ->with('promotions.product:id,name')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $event ? [
                'id' => $event->id,
                'name' => $event->name,
                'start_date' => $event->start_date->toDateString(),
                'end_date' => $event->end_date->toDateString(),
                'promotions' => $event->promotions->map(fn ($promotion) => [
                    'product_id' => $promotion->product_id,
                    'product_name' => $promotion->product?->name,
                    'discount_type' => $promotion->discount_type,
                    'discount_value' => $promotion->discount_value,
                ])->values(),
            ] : null,
        ]);
    }

    public function customers(Request $request)
    {
        $filters = $request->validate([
            'event_id' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'success' => true,
            'data' => Customer::query()
                ->with('event:id,name')
                ->when($filters['event_id'] ?? null, fn ($query, $eventId) => $query->where('event_id', $eventId))
                ->latest()
                ->get(['id', 'event_id', 'name', 'phone', 'created_at']),
        ]);
    }

    public function storeCustomer(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $storeId = (int) $request->user()->store_id;
        $customer = DB::transaction(function () use ($data, $storeId) {
            Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();

            $event = Event::query()
                ->acceptingRegistrations()
                ->lockForUpdate()
                ->first();

            if (! $event) {
                throw ValidationException::withMessages([
                    'name' => 'Pendaftaran hanya tersedia saat ada event yang sedang aktif.',
                ]);
            }

            return Customer::create([
                ...$data,
                'store_id' => $storeId,
                'event_id' => $event->id,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Peserta berhasil didaftarkan pada event aktif.',
            'data' => $customer->load('event:id,name'),
        ], 201);
    }
}
