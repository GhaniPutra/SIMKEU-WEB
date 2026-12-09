<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Event;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request, ?Customer $customer = null)
    {
        $eventId = $request->query('event_id', $customer?->event_id);
        $selectedEvent = $eventId ? Event::query()->findOrFail($eventId) : null;
        $events = Event::query()
            ->withCount('customers')
            ->orderByDesc('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'start_date', 'end_date']);
        $activeEvent = Event::query()
            ->acceptingRegistrations()
            ->withCount(['customers', 'promotions'])
            ->first();

        if ($customer) {
            $customer->loadMissing('event.promotions.product:id,name,sell_price,unit');
        }

        $search = trim((string) $request->query('q', ''));
        $canView = $request->user()->hasPermission('customers.view')
            || $request->user()->hasPermission('customers.update')
            || $request->user()->hasPermission('customers.delete');
        $customers = Customer::query()
            ->with('event')
            ->when($selectedEvent, fn ($query) => $query->where('event_id', $selectedEvent->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total_customers' => Customer::query()->count(),
            'active_event_customers' => (int) ($activeEvent?->customers_count ?? 0),
            'active_promos_count' => (int) ($activeEvent?->promotions_count ?? 0),
            'total_events' => $events->count(),
        ];

        return view('customers.index', [
            'activeEvent' => $activeEvent,
            'canView' => $canView,
            'customers' => $customers,
            'editing' => $customer,
            'events' => $events,
            'search' => $search,
            'selectedEvent' => $selectedEvent,
            'summary' => $summary,
        ]);
    }

    public function edit(Request $request, Customer $customer)
    {
        return $this->index($request, $customer);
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
