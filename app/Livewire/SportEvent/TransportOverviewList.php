<?php

declare(strict_types=1);

namespace App\Livewire\SportEvent;

use App\Enums\AppRoles;
use App\Enums\TransportCoverage;
use App\Enums\TransportDirection;
use App\Models\SportEvent;
use App\Models\TransportOffer;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Services\Transport\TransportOverview;
use App\Services\TransportRequestService;
use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Who of the entered racers has transport, travels on their own, or still needs a seat.
 */
class TransportOverviewList extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    #[Locked]
    public SportEvent $sportEvent;

    private ?TransportOverview $overview = null;

    /** @var Collection<int, TransportOffer>|null */
    private ?Collection $manageableOffers = null;

    public function table(Table $table): Table
    {
        return $table
            ->query(TransportOverview::enteredRacers($this->sportEvent->id))
            ->heading(__('transport.overview.heading'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('last_name')->orderBy('first_name'))
            ->columns([
                ViewColumn::make('last_name')
                    ->label(__('transport.overview.racer'))
                    ->view('filament.tables.columns.transport-racer')
                    ->searchable(['first_name', 'last_name', 'reg_number']),
                $this->wayColumn('there', TransportDirection::There),
                $this->wayColumn('back', TransportDirection::Back),
                ViewColumn::make('assign')
                    ->label('')
                    ->view('filament.tables.columns.transport-assign')
                    ->disabledClick(fn (UserRaceProfile $record): bool => $this->offersFor($record, null) === [])
                    ->action($this->assignAction()),
            ])
            ->filters([
                Filter::make('needs_transport')
                    ->label(__('transport.overview.only_missing'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereKey($this->overview()->idsNeedingTransport())),
            ])
            ->recordActions([
                $this->markOwnAction(),
                $this->unmarkOwnAction(),
            ])
            ->defaultPaginationPageOption(25)
            ->paginated([25, 50, 100]);
    }

    private function wayColumn(string $name, TransportDirection $way): TextColumn
    {
        $isBack = $way === TransportDirection::Back;

        return TextColumn::make($name)
            ->label(__('transport.overview.'.$name))
            ->state(function (UserRaceProfile $record) use ($isBack): TransportCoverage {
                $racer = $this->overview()->for($record->id);

                return $isBack ? $racer->back : $racer->there;
            })
            ->badge()
            ->formatStateUsing(fn (TransportCoverage $state): string => $state->label())
            ->color(fn (TransportCoverage $state): string => $state->color())
            ->description(function (UserRaceProfile $record) use ($isBack): ?string {
                $racer = $this->overview()->for($record->id);

                return $isBack ? $racer->backDriver : $racer->thereDriver;
            });
    }

    /**
     * Puts the racer in one of the cars the user may manage: any for a manager, own ones for a driver.
     */
    private function assignAction(): Action
    {
        return Action::make('assignToCar')
            ->label(__('transport.actions.assign_to_car.label'))
            ->visible(fn (UserRaceProfile $record): bool => $this->offersFor($record, null) !== [])
            ->modalHeading(fn (UserRaceProfile $record): string => __('transport.actions.assign_to_car.modal_heading', [
                'name' => $record->first_name.' '.$record->last_name,
            ]))
            ->modalDescription(__('transport.actions.add_passengers.modal_description'))
            ->modalSubmitActionLabel(__('transport.actions.add_passengers.modal_submit'))
            ->schema(fn (UserRaceProfile $record): array => [
                $this->directionSelect($record),
                Select::make('transport_offer_id')
                    ->label(__('transport.actions.assign_to_car.car'))
                    ->helperText(__('transport.actions.assign_to_car.car_helper'))
                    ->options(fn (Get $get): array => $this->offersFor($record, $this->directionFrom($get('direction'))))
                    ->required(),
                Textarea::make('note')
                    ->label(__('transport.note'))
                    ->placeholder(__('transport.actions.add_passengers.note_placeholder'))
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(function (UserRaceProfile $record, array $data): void {
                $offer = $this->manageableOffers()->firstWhere('id', '=', (int) $data['transport_offer_id']);
                /** @var User $user */
                $user = Auth::user();

                $added = $offer === null ? null : app(TransportRequestService::class)->addPassengers(
                    $offer,
                    [$record->id],
                    TransportDirection::from((string) $data['direction']),
                    $user,
                    isset($data['note']) ? (string) $data['note'] : null,
                );

                if ($added !== null) {
                    $this->announce(__('transport.actions.add_passengers.notification_title'));

                    return;
                }

                Notification::make()
                    ->title(__('transport.crew_changed_meanwhile'))
                    ->body(__('transport.crew_changed_meanwhile_body'))
                    ->danger()
                    ->send();
                $this->dispatch('transport-requests-changed');
            });
    }

    private function markOwnAction(): Action
    {
        return Action::make('markOwn')
            ->label(__('transport.actions.mark_own.label'))
            ->icon(LucideIcon::Route)
            ->iconButton()
            ->tooltip(__('transport.actions.mark_own.label'))
            ->color('gray')
            ->authorize(fn (UserRaceProfile $record): bool => $this->canArrangeFor($record))
            ->visible(fn (UserRaceProfile $record): bool => $this->overview()->for($record->id)->needsTransport())
            ->modalHeading(__('transport.actions.mark_own.modal_heading'))
            ->modalDescription(__('transport.actions.mark_own.modal_description'))
            ->modalSubmitActionLabel(__('transport.actions.mark_own.modal_submit'))
            ->schema(fn (UserRaceProfile $record): array => [$this->directionSelect($record)])
            ->action(function (UserRaceProfile $record, array $data): void {
                app(TransportRequestService::class)->arrangeOwn(
                    $this->sportEvent,
                    $record,
                    TransportDirection::from((string) $data['direction']),
                );

                $this->announce(__('transport.actions.mark_own.notification_title'));
            });
    }

    private function unmarkOwnAction(): Action
    {
        return Action::make('unmarkOwn')
            ->label(__('transport.actions.unmark_own.label'))
            ->icon(LucideIcon::Undo2)
            ->iconButton()
            ->tooltip(__('transport.actions.unmark_own.label'))
            ->color('gray')
            ->authorize(fn (UserRaceProfile $record): bool => $this->canArrangeFor($record))
            ->visible(function (UserRaceProfile $record): bool {
                $racer = $this->overview()->for($record->id);

                return $racer->there === TransportCoverage::Own || $racer->back === TransportCoverage::Own;
            })
            ->action(function (UserRaceProfile $record): void {
                app(TransportRequestService::class)->cancelOwn($this->sportEvent, $record);

                $this->announce(__('transport.actions.unmark_own.notification_title'));
            });
    }

    /**
     * Only the ways for which the racer does not sit in any car.
     */
    private function directionSelect(UserRaceProfile $raceProfile): Select
    {
        $free = $this->overview()->for($raceProfile->id)->freeDirection();

        return Select::make('direction')
            ->label(__('transport.direction'))
            ->options(array_filter(
                TransportDirection::enumArray(),
                static fn (string $value): bool => $free !== null && $free->covers(TransportDirection::from($value)),
                ARRAY_FILTER_USE_KEY,
            ))
            ->default($free?->value)
            ->live()
            ->required();
    }

    /**
     * Cars with a free seat for the racer; without a direction any free way of the racer is enough.
     *
     * @return array<int, string>
     */
    private function offersFor(UserRaceProfile $raceProfile, ?TransportDirection $direction): array
    {
        $free = $this->overview()->for($raceProfile->id)->freeDirection();

        if ($free === null) {
            return [];
        }

        $options = [];

        foreach ($this->manageableOffers() as $offer) {
            $freeSeats = $direction !== null
                ? ($offer->direction->covers($direction) ? $offer->freeSeatsFor($direction) : 0)
                : ($offer->direction->overlaps($free) ? $offer->maxRequestableSeats() : 0);

            if ($freeSeats > 0) {
                $options[$offer->id] = implode(' · ', array_filter([
                    $offer->driverName(),
                    $offer->vehicle?->name,
                    $offer->departure_place,
                    __('transport.free_seats').': '.$freeSeats,
                ]));
            }
        }

        return $options;
    }

    private function directionFrom(mixed $state): ?TransportDirection
    {
        return $state instanceof TransportDirection ? $state : TransportDirection::tryFrom((string) $state);
    }

    private function announce(string $title): void
    {
        Notification::make()->title($title)->success()->send();

        $this->dispatch('transport-requests-changed');
    }

    private function canArrangeFor(UserRaceProfile $raceProfile): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null
            && ($raceProfile->user_id === $user->id || $user->hasRole(AppRoles::transportManagers()));
    }

    private function overview(): TransportOverview
    {
        return $this->overview ??= new TransportOverview($this->sportEvent->id);
    }

    /**
     * @return Collection<int, TransportOffer>
     */
    private function manageableOffers(): Collection
    {
        return $this->manageableOffers ??= TransportOffer::query()
            ->forEvent($this->sportEvent->id)
            ->active()
            ->with(['user', 'driverRaceProfile', 'vehicle', 'requests'])
            ->get()
            ->filter(fn (TransportOffer $offer): bool => Auth::user()?->can('managePassengers', $offer) ?? false);
    }

    /**
     * Re-renders the overview when offers, seats or entries change elsewhere on the page.
     */
    #[On('transport-requests-changed')]
    #[On('entry-created')]
    public function refreshOverview(): void
    {
    }

    public function render(): View
    {
        // An action may have changed the seats since the snapshot was taken.
        $this->overview = null;
        $this->manageableOffers = null;

        /** @var view-string $template */
        $template = 'livewire.sport-event.transport-overview-list';

        return view($template, ['overview' => $this->overview()]);
    }
}
