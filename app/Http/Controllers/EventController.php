<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index(Request $request)
    {
        Event::query()
            ->where('status', 'active')
            ->whereDate('end_date', '<', today())
            ->update(['status' => 'inactive']);

        $statusFilter = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $events = Event::query()
            ->withCount(['customers', 'promotions'])
            ->with(['promotions.product:id,name,sell_price,unit'])
            ->when(in_array($statusFilter, ['active', 'inactive'], true), fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $activeEvent = Event::query()
            ->where('status', 'active')
            ->withCount(['customers', 'promotions'])
            ->with(['promotions.product:id,name,sell_price,unit'])
            ->orderByDesc('start_date')
            ->first();

        $summary = [
            'total_events' => Event::query()->count(),
            'active_events' => Event::query()->where('status', 'active')->count(),
            'total_participants' => Customer::query()->count(),
            'active_promos' => (int) ($activeEvent?->promotions_count ?? 0),
        ];

        return view('events.index', compact('events', 'activeEvent', 'summary', 'search', 'statusFilter'));
    }

    public function create()
    {
        return view('events.form', [
            'event' => new Event,
            'products' => Product::query()->orderBy('name')->get(),
            'selectedPromotions' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $promotions = $this->selectedPromotions($data['promotions'] ?? []);
        unset($data['promotions']);

        if ($data['end_date'] < today()->toDateString()) {
            $data['status'] = 'inactive';
        }

        $storeId = (int) $request->user()->store_id;
        $event = DB::transaction(function () use ($data, $promotions, $storeId) {
            if ($data['status'] === 'active') {
                $this->lockStore($storeId);
                Event::query()->where('status', 'active')->update(['status' => 'inactive']);
            }

            $event = Event::create([...$data, 'store_id' => $storeId]);
            $this->savePromotions($event, $promotions);

            return $event;
        });

        return redirect()->route('events.index')->with('success', "Event \"{$event->name}\" berhasil dibuat.");
    }

    public function edit(Event $event)
    {
        $event->load('promotions');

        return view('events.form', [
            'event' => $event,
            'products' => Product::query()->orderBy('name')->get(),
            'selectedPromotions' => $event->promotions->keyBy('product_id'),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $data = $this->validatedData($request);
        $promotions = $this->selectedPromotions($data['promotions'] ?? []);
        unset($data['promotions']);

        $ended = $data['end_date'] < today()->toDateString();
        if ($ended) {
            $data['status'] = 'inactive';
        }

        $storeId = (int) $request->user()->store_id;
        DB::transaction(function () use ($data, $promotions, $storeId, $event) {
            if ($data['status'] === 'active') {
                $this->lockStore($storeId);
                Event::query()->where('id', '<>', $event->id)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive']);
            }

            $event->update($data);
            $this->savePromotions($event, $promotions);
        });

        $message = $ended
            ? 'Event diperbarui dan dinonaktifkan karena masa berlakunya sudah berakhir.'
            : "Event \"{$event->name}\" berhasil diperbarui.";

        return redirect()->route('events.index')->with('success', $message);
    }

    public function updateStatus(Request $request, Event $event)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($data['status'] === 'active' && $event->end_date->lt(today())) {
            return back()->with('error', 'Event yang sudah berakhir tidak dapat diaktifkan kembali.');
        }

        DB::transaction(function () use ($data, $event, $request) {
            if ($data['status'] === 'active') {
                $this->lockStore((int) $request->user()->store_id);
                Event::query()->where('id', '<>', $event->id)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive']);
            }

            $event->update(['status' => $data['status']]);
        });

        $message = $data['status'] === 'active' ? 'Event berhasil diaktifkan.' : 'Event berhasil dinonaktifkan.';

        return redirect()->route('events.index')->with('success', $message);
    }

    public function destroy(Event $event)
    {
        if ($event->customers()->exists()) {
            return back()->with('error', 'Event yang sudah memiliki peserta tidak dapat dihapus. Nonaktifkan event untuk menyimpan riwayatnya.');
        }

        $event->delete();

        return redirect()->route('events.index')->with('success', 'Event berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'promotions' => ['nullable', 'array'],
            'promotions.*.product_id' => [
                'required',
                'distinct',
                Rule::exists('products', 'id')->where('store_id', $request->user()->store_id),
            ],
            'promotions.*.selected' => ['nullable', 'boolean'],
            'promotions.*.discount_type' => ['nullable', Rule::in(['percentage', 'fixed'])],
            'promotions.*.discount_value' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ], [
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
            'promotions.*.product_id.exists' => 'Produk harus berasal dari toko ini.',
            'promotions.*.product_id.distinct' => 'Satu produk hanya dapat dipilih satu kali.',
        ]);

        $selectedProductIds = collect($data['promotions'] ?? [])
            ->filter(fn (array $row) => filter_var($row['selected'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->pluck('product_id');
        $productPrices = Product::query()->whereIn('id', $selectedProductIds)->pluck('sell_price', 'id');

        foreach ($data['promotions'] ?? [] as $index => $row) {
            if (! filter_var($row['selected'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $errors = [];
            if (! in_array($row['discount_type'] ?? null, ['percentage', 'fixed'], true)) {
                $errors["promotions.{$index}.discount_type"] = 'Pilih jenis diskon yang valid.';
            }
            if (! is_numeric($row['discount_value'] ?? null) || (float) $row['discount_value'] <= 0) {
                $errors["promotions.{$index}.discount_value"] = 'Nilai diskon harus lebih besar dari nol.';
            } elseif (($row['discount_type'] ?? null) === 'percentage' && (float) $row['discount_value'] > 100) {
                $errors["promotions.{$index}.discount_value"] = 'Diskon persentase maksimal 100.';
            } elseif (($row['discount_type'] ?? null) === 'fixed' && (float) $row['discount_value'] > (float) ($productPrices[$row['product_id']] ?? 0)) {
                $errors["promotions.{$index}.discount_value"] = 'Diskon nominal tidak boleh melebihi harga jual produk.';
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $data;
    }

    private function selectedPromotions(array $rows): array
    {
        return collect($rows)
            ->filter(fn (array $row) => filter_var($row['selected'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->map(fn (array $row) => [
                'product_id' => $row['product_id'],
                'discount_type' => $row['discount_type'],
                'discount_value' => $row['discount_value'],
            ])
            ->values()
            ->all();
    }

    private function savePromotions(Event $event, array $promotions): void
    {
        $event->promotions()->delete();

        foreach ($promotions as $promotion) {
            $event->promotions()->create($promotion);
        }
    }

    private function lockStore(int $storeId): void
    {
        Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();
    }
}
