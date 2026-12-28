<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookingResource;
use App\Models\Booking;
use App\Models\BookingBlock;
use App\Shop\Bookings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Advance bookings: list, answer, suggest or move to another time, and close days or times. The rules are in
 * App\Shop\Bookings; a refused change answers 422 (or 409 when another device changed the booking) with the reason.
 */
class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $show = $request->validate(['show' => ['nullable', Rule::in(['waiting', 'open', 'all'])]])['show'] ?? 'open';

        return BookingResource::collection(Booking::query()
            ->with('product')
            ->when($show === 'waiting', fn ($query) => $query->waiting())
            ->when($show === 'open', fn ($query) => $query->active())
            ->when($show === 'all', fn ($query) => $query->latest('id'), fn ($query) => $query->orderBy('date')->orderBy('time')->orderBy('id'))
            ->paginate(30));
    }

    public function show(Booking $booking): BookingResource
    {
        return new BookingResource($booking->load('product'));
    }

    /** The times of a day, for the team: the notice customers need does not apply. */
    public function times(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'booking' => ['nullable', 'string', 'max:20']]);
        $date = Carbon::createFromFormat('!Y-m-d', $data['date']);
        Bookings::checkDay($date);
        $except = isset($data['booking']) ? Booking::firstWhere('reference', $data['booking']) : null;

        return response()->json([
            'date' => $data['date'],
            'day_label' => Booking::dayLabel($date),
            'times' => Bookings::times($date, $except, forTeam: true),
        ]);
    }

    public function status(Request $request, Booking $booking): BookingResource
    {
        $to = BookingStatus::from($request->validate(['status' => ['required', Rule::enum(BookingStatus::class)]])['status']);
        abort_unless($request->user()->allows($to->permission()), 403, __('admin.no_permission'));

        Bookings::setStatus($booking, $to, $request->user());

        return new BookingResource($booking->load('product'));
    }

    /** "suggest" offers the new time and waits for the customer's answer; without it the booking simply moves. */
    public function move(Request $request, Booking $booking): BookingResource
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'suggest' => ['sometimes', 'boolean'],
        ]);

        Bookings::move($booking, Carbon::createFromFormat('!Y-m-d', $data['date']), $data['time'], $request->user(), (bool) ($data['suggest'] ?? false));

        return new BookingResource($booking->load('product'));
    }

    public function blocks(): JsonResponse
    {
        return response()->json(['data' => BookingBlock::whereDate('date', '>=', today())->orderBy('date')->orderBy('time')->get()->map(self::block(...))]);
    }

    public function close(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(['data' => self::block(Bookings::close($data['date'], $data['time'] ?? null, $data['reason'] ?? null, $request->user()))]);
    }

    public function open(BookingBlock $block): JsonResponse
    {
        $block->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * @return array{id: int, date: string, time: string|null, label: string, reason: string|null}
     */
    private static function block(BookingBlock $block): array
    {
        return ['id' => $block->id, 'date' => $block->date->toDateString(), 'time' => $block->time, 'label' => $block->label(), 'reason' => $block->reason];
    }
}
