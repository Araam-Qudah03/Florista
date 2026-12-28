<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingBlock;
use App\Models\User;
use App\Shop\BookingRefused;
use App\Shop\Bookings;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * The buttons on a booking, with the same rules as the app (App\Shop\Bookings).
 */
final class BookingActions
{
    /**
     * @return list<Action|ActionGroup>
     */
    public static function all(): array
    {
        return [
            self::to(BookingStatus::Confirmed)->color('success')->icon(Heroicon::OutlinedCheck),
            self::to(BookingStatus::Completed)->color('primary')->icon(Heroicon::OutlinedCheckBadge),
            self::move('suggest', true),
            ActionGroup::make([
                self::move('move', false),
                Action::make('whatsapp')
                    ->label(__('booking.whatsapp'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->url(fn (Booking $record): string => $record->whatsappUrl($record->status === BookingStatus::Suggested ? $record->suggestionText() : null), shouldOpenInNewTab: true),
                self::to(BookingStatus::Rejected)->color('danger')->icon(Heroicon::OutlinedXCircle)->requiresConfirmation()->modalDescription(__('booking.sure')),
                self::to(BookingStatus::Cancelled)->color('danger')->icon(Heroicon::OutlinedXCircle)->requiresConfirmation()->modalDescription(__('booking.sure')),
                self::to(BookingStatus::Pending)->color('gray')->icon(Heroicon::OutlinedArrowUturnLeft),
            ]),
        ];
    }

    /** Closes a day or one time for new bookings. */
    public static function close(): Action
    {
        return Action::make('close')
            ->label(__('booking.close_day'))
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('gray')
            ->authorize(fn (): bool => self::user()->allows(BookingStatus::Confirmed->permission()))
            ->modalDescription(__('booking.close_hint'))
            ->schema([
                DatePicker::make('date')->label(__('booking.move_date'))->minDate(today())->required()->live(),
                Select::make('time')->label(__('booking.move_time'))->placeholder(__('booking.whole_day'))
                    ->options(fn (Get $get): array => self::timeOptions($get('date'), null, false)),
                TextInput::make('reason')->label(__('booking.reason'))->maxLength(120),
            ])
            ->action(function (array $data): void {
                Bookings::close(Carbon::parse($data['date'])->toDateString(), $data['time'] ?? null, $data['reason'] ?? null, self::user());
                Notification::make()->success()->title(__('booking.saved'))->send();
            });
    }

    public static function open(): Action
    {
        $blocks = fn (): array => BookingBlock::whereDate('date', '>=', today())->orderBy('date')->get()
            ->mapWithKeys(fn (BookingBlock $block): array => [$block->id => $block->label().($block->reason ? ' · '.$block->reason : '')])->all();

        return Action::make('open')
            ->label(__('booking.open_again'))
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('gray')
            ->authorize(fn (): bool => self::user()->allows(BookingStatus::Confirmed->permission()))
            ->visible(fn (): bool => BookingBlock::whereDate('date', '>=', today())->exists())
            ->schema([Select::make('block')->label(__('booking.closed_list'))->options($blocks)->required()])
            ->action(function (array $data): void {
                BookingBlock::find($data['block'])?->delete();
                Notification::make()->success()->title(__('booking.saved'))->send();
            });
    }

    private static function to(BookingStatus $to): Action
    {
        return Action::make($to->value)
            ->label(fn (Booking $record): string => __('booking.action.'.($record->status === BookingStatus::Suggested && $to === BookingStatus::Confirmed ? 'accepted' : $to->value)))
            ->visible(fn (Booking $record): bool => in_array($to, $record->status->next(), true))
            ->authorize(fn (): bool => self::user()->allows($to->permission()))
            ->action(fn (Booking $record) => self::guard(fn () => Bookings::setStatus($record, $to, self::user())));
    }

    private static function move(string $name, bool $suggest): Action
    {
        return Action::make($name)
            ->label(__('booking.'.$name))
            ->icon(Heroicon::OutlinedCalendar)
            ->color('info')
            ->visible(fn (Booking $record): bool => $record->status->isActive() && (! $suggest || $record->status !== BookingStatus::Confirmed))
            ->authorize(fn (): bool => self::user()->allows(BookingStatus::Confirmed->permission()))
            ->schema([
                DatePicker::make('date')->label(__('booking.move_date'))->minDate(today())->maxDate(Bookings::lastDay())->required()->live(),
                Select::make('time')->label(__('booking.move_time'))->required()
                    ->options(fn (Get $get, Booking $record): array => self::timeOptions($get('date'), $record, true)),
            ])
            ->action(fn (Booking $record, array $data) => self::guard(fn () => Bookings::move($record, Carbon::parse($data['date'])->startOfDay(), $data['time'], self::user(), $suggest)));
    }

    /**
     * @return array<string, string>
     */
    private static function timeOptions(?string $date, ?Booking $except, bool $freeOnly): array
    {
        return $date
            ? collect(Bookings::times(Carbon::parse($date)->startOfDay(), $except, forTeam: true))
                ->when($freeOnly, fn ($times) => $times->where('state', Bookings::FREE))
                ->pluck('label', 'time')->all()
            : [];
    }

    private static function guard(callable $change): void
    {
        try {
            $change();
            Notification::make()->success()->title(__('booking.saved'))->send();
        } catch (BookingRefused $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    private static function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
