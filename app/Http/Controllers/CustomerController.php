<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(Request $request, ?Customer $customer = null)
    {
        $eventId = $request->query('event_id', $customer?->event_id);
        $selectedEvent = $eventId ? Event::query()->findOrFail($eventId) : null;
        $events = Event::query()->orderByDesc('start_date')->orderBy('name')->get(['id', 'name', 'status', 'start_date', 'end_date']);
        $activeEvent = Event::query()
            ->where('status', 'active')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->first();
        $canView = $request->user()->hasPermission('customers.view')
            || $request->user()->hasPermission('customers.update')
            || $request->user()->hasPermission('customers.delete');
        $customers = Customer::query()
            ->with('event')
            ->when($selectedEvent, fn ($query) => $query->where('event_id', $selectedEvent->id))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'activeEvent' => $activeEvent,
            'canView' => $canView,
            'customers' => $customers,
            'editing' => $customer,
            'events' => $events,
            'selectedEvent' => $selectedEvent,
        ]);
    }

    public function edit(Request $request, Customer $customer)
    {
        return $this->index($request, $customer);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $storeId = (int) $request->user()->store_id;
        $customer = DB::transaction(function () use ($data, $storeId) {
            Store::query()->whereKey($storeId)->lockForUpdate()->firstOrFail();

            $event = Event::query()
                ->where('status', 'active')
                ->whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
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

        return redirect()->route('customers.index')->with('success', "Peserta \"{$customer->name}\" berhasil didaftarkan pada event aktif.");
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $customer->update($data);

        return redirect()->route('customers.index', ['event_id' => $customer->event_id])
            ->with('success', 'Data peserta berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $eventId = $customer->event_id;
        $customer->delete();

        return redirect()->route('customers.index', ['event_id' => $eventId])
            ->with('success', 'Data peserta berhasil dihapus.');
    }
}
