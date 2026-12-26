<?php

namespace App\Livewire\Ops;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\LiveOrders;
use App\Shop\ShopStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The shop team's live orders screen, as Baianati Platform's operations screen ("إدارة العمليات"): new orders arrive
 * with a loud bell, Accept sets Confirmed, Cancel asks a reason, status buttons move an order on, the shop status
 * (open, busy with extra preparation time, or paused) sets how the site takes orders, and waiter calls from table
 * sessions show at the top.
 *
 * The board checks for changes every few seconds (config shop.orders.board_poll_seconds); the Android app gets push
 * notifications in a later step.
 */
class Board extends Component
{
    public ?int $detailsId = null;

    public ?int $cancelId = null;

    public string $cancelReason = '';

    public string $flash = '';

    public int $busyExtra = 20;

    /** The busy length as the select sends it: "30", "60", "120", or "" for until it is turned off. */
    public string $busyDuration = '30';

    public function accept(int $id): void
    {
        $this->move($id, OrderStatus::Confirmed);
    }

    /**
     * The order's next step: Processing, Ready, On the way (delivery only), Completed.
     */
    public function advance(int $id): void
    {
        $order = Order::findOrFail($id);
        $next = $order->status->next($order->channel);

        if ($next && $next !== OrderStatus::Confirmed) {
            $this->move($id, $next);
        }
    }

    public function openCancel(int $id): void
    {
        $this->staff(Permission::OrdersCancel);
        $this->resetValidation();
        $this->cancelReason = '';
        $this->cancelId = $id;
    }

    public function closeCancel(): void
    {
        $this->cancelId = null;
        $this->cancelReason = '';
    }

    public function confirmCancel(): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'min:3', 'max:300']], [], ['cancelReason' => __('ops.cancel_reason')]);

        $this->move((int) $this->cancelId, OrderStatus::Cancelled, trim($this->cancelReason));
        $this->closeCancel();
    }

    public function showDetails(int $id): void
    {
        $this->staff();
        $this->detailsId = $id;
    }

    public function closeDetails(): void
    {
        $this->detailsId = null;
    }

    public function setOpen(): void
    {
        $this->changeStatus(ShopStatus::OPEN);
    }

    public function setPaused(): void
    {
        $this->changeStatus(ShopStatus::PAUSED);
    }

    public function setBusy(): void
    {
        $this->validate([
            'busyExtra' => ['required', Rule::in(ShopStatus::EXTRA_MINUTES)],
            'busyDuration' => ['nullable', Rule::in(ShopStatus::DURATION_MINUTES)],
        ]);

        $duration = $this->busyDuration === '' ? null : (int) $this->busyDuration;

        $this->changeStatus(ShopStatus::BUSY, $this->busyExtra, $duration);
    }

    public function handleCall(int $id): void
    {
        $call = WaiterCall::find($id);

        if ($call) {
            LiveOrders::handleCall($call, $this->staff(Permission::OrdersStatus));
        }
    }

    #[Computed]
    public function details(): ?Order
    {
        return $this->detailsId
            ? Order::with(['lines', 'salesUnit', 'statusChanges.user'])->find($this->detailsId)
            : null;
    }

    public function render(): View
    {
        $user = $this->staff();
        unset($this->details);

        ['pending' => $pending, 'working' => $working, 'calls' => $calls] = LiveOrders::now();
        $today = Order::where('created_at', '>=', now()->startOfDay())->where('status', OrderStatus::Completed);

        return view('livewire.ops.board', [
            'pending' => $pending,
            'working' => $working,
            'calls' => $calls,
            'shop' => ShopStatus::payload(),
            'completedToday' => (clone $today)->count(),
            'salesToday' => $user->allows(Permission::SalesView) ? (float) (clone $today)->sum('total') : null,
            'canMove' => $user->allows(Permission::OrdersStatus),
            'canCancel' => $user->allows(Permission::OrdersCancel),
            'ring' => $pending->count() + $calls->count(),
            'latestKey' => $pending->max('id').'-'.$calls->max('id'),
        ])->extends('layouts.ops', ['title' => __('ops.title')])->section('content');
    }

    private function changeStatus(string $status, ?int $extraMinutes = null, ?int $durationMinutes = null): void
    {
        ShopStatus::change($status, $extraMinutes, $durationMinutes, $this->staff(Permission::OrdersStatus), 'ops');
    }

    private function move(int $id, OrderStatus $to, ?string $reason = null): void
    {
        $user = $this->staff($to === OrderStatus::Cancelled ? Permission::OrdersCancel : Permission::OrdersStatus);
        $order = Order::findOrFail($id);

        try {
            $order->moveTo($to, $user, $reason);
            $this->flash = '';
        } catch (InvalidArgumentException) {
            $this->flash = __('ops.stale', ['n' => $order->number]);
        }
    }

    private function staff(Permission $permission = Permission::OrdersView): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->allows($permission), 403, __('admin.no_permission'));

        return $user;
    }
}
