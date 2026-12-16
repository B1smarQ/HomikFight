<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\CreateBooking;
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('bookings/index', ['bookings' => Booking::with('event.team')->where('user_id', $request->user()->id)
            ->latest('id')->paginate(15)]);
    }

    public function show(Booking $booking): Response
    {
        abort_unless(Gate::allows('view', $booking), 404);
        $booking->load('event.team', 'tickets');

        return Inertia::render('bookings/show', ['booking' => $booking,
            'canCancel' => $booking->status === 'confirmed' && now()->lessThan($booking->event->starts_at)
                && ! $booking->tickets->contains('status', 'used')]);
    }

    public function store(StoreBookingRequest $request, Event $event, CreateBooking $create): RedirectResponse
    {
        abort_unless(Gate::allows('view', $event), 404);
        $booking = $create->handle($request->user(), $event, $request->integer('quantity'), $request->validated('request_key'));

        return to_route('bookings.show', $booking);
    }

    public function destroy(Booking $booking, CancelBooking $cancel): RedirectResponse
    {
        abort_unless(Gate::allows('view', $booking), 404);
        $cancel->handle($booking);

        return back();
    }
}
