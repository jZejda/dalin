<?php

declare(strict_types=1);

namespace App\Livewire\SportEvent;

use App\Enums\AppRoles;
use App\Enums\SportEventTransportType;
use App\Enums\TransportDirection;
use App\Livewire\SportEvent\Concerns\HasRemovalReasonField;
use App\Models\SportEvent;
use App\Models\TransportOffer;
use App\Models\TransportRequest;
use App\Models\User;
use App\Models\UserRaceProfile;
use App\Models\Vehicle;
use App\Services\Transport\TransportOverview;
use App\Services\TransportRequestService;
use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class TransportList extends Component implements HasActions, HasForms, HasTable
{
    use HasRemovalReasonField;
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    #[Locked]
    public SportEvent $sportEvent;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                TransportOffer::query()
                    ->forEvent($this->sportEvent->id)
                    ->with(['user', 'driverRaceProfile', 'vehicle', 'requests.user', 'requests.userRaceProfile'])
                    ->where(function (Builder $query): void {
                        $query->where('active', '=', true)
                            ->orWhere('user_id', '=', Auth::id());
                    })
            )
            ->columns([
                ViewColumn::make('user.name')
                    ->label(__('transport.driver'))
                    ->view('filament.tables.columns.transport-driver')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $query): Builder => $query
                        ->whereRelation('user', 'name', 'like', "%{$search}%")
                        ->orWhereHas('driverRaceProfile', fn (Builder $query): Builder => $query
                            ->whereAny(['first_name', 'last_name'], 'like', "%{$search}%")))),
                TextColumn::make('vehicle.name')
                    ->label(__('transport.vehicle'))
                    ->icon(LucideIcon::Car)
                    ->formatStateUsing(fn (string $state, TransportOffer $record): string => $record->vehicle?->isClubVehicle() === true
                        ? __('transport.club_vehicle_prefix').' '.$state
                        : $state),
                TextColumn::make('departure_place')
                    ->label(__('transport.departure_place'))
                    ->description(fn (TransportOffer $record): ?string => $record->note)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('direction')
                    ->label(__('transport.direction'))
                    ->badge()
                    ->formatStateUsing(fn (TransportDirection $state): string => $state->label())
                    ->color('info'),
                TextColumn::make('free_seats')
                    ->label(__('transport.free_seats'))
                    ->state(fn (TransportOffer $record): string => $record->freeSeats().' / '.$record->seats_offered)
                    ->badge()
                    ->color(fn (TransportOffer $record): string => $record->freeSeats() > 0 ? 'success' : 'danger'),
                ViewColumn::make('crew')
                    ->label(__('transport.crew'))
                    ->view('filament.tables.columns.transport-crew'),
                TextColumn::make('distance_km')
                    ->label(__('transport.distance_km'))
                    ->suffix(' '.__('transport.distance_km_suffix'))
                    ->placeholder('—'),
                TextColumn::make('contribution')
                    ->label(__('transport.contribution'))
                    ->suffix(' '.__('transport.contribution_suffix'))
                    ->placeholder(__('transport.without_contribution')),
                IconColumn::make('active')
                    ->label(__('transport.active'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                $this->offerCreateAction(),
            ])
            ->recordActions([
                Action::make('requestSeat')
                    ->label(__('transport.request_seat'))
                    ->icon(LucideIcon::Hand)
                    ->color('success')
                    ->iconButton()
                    ->tooltip(__('transport.request_seat'))
                    ->visible(fn (TransportOffer $record): bool => $record->user_id !== Auth::id()
                        && $record->active
                        && $record->maxRequestableSeats() > 0)
                    ->schema(fn (TransportOffer $record): array => [
                        Select::make('user_race_profile_id')
                            ->label(__('transport.racer'))
                            ->options(fn (Get $get): array => $this->ownPassengerOptions($this->directionFrom($get, $record)))
                            ->default(function () use ($record): ?int {
                                $options = $this->ownPassengerOptions($record->direction);

                                return count($options) === 1 ? array_key_first($options) : null;
                            })
                            ->placeholder(__('transport.racer_placeholder'))
                            ->helperText(__('transport.racer_helper')),
                        Select::make('direction')
                            ->label(__('transport.direction'))
                            ->options($this->directionOptionsFor($record))
                            ->default($record->direction->value)
                            ->live()
                            ->required(),
                        TextInput::make('seats')
                            ->label(__('transport.seats'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue($record->maxRequestableSeats())
                            ->default(1)
                            ->required(),
                        Textarea::make('note')
                            ->label(__('transport.note'))
                            ->placeholder(__('transport.note_placeholder'))
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->modalHeading(__('transport.request_seat'))
                    ->action(function (TransportOffer $record, array $data): void {
                        /** @var User $user */
                        $user = Auth::user();

                        app(TransportRequestService::class)->create(
                            $record,
                            $user,
                            TransportDirection::from((string) $data['direction']),
                            (int) $data['seats'],
                            isset($data['note']) ? (string) $data['note'] : null,
                            UserRaceProfile::query()
                                ->where('user_id', '=', $user->id)
                                ->whereKey($data['user_race_profile_id'] ?? null)
                                ->first(),
                        );

                        Notification::make()
                            ->title(__('transport.request_sent'))
                            ->body(__('transport.request_sent_body'))
                            ->success()
                            ->send();

                        $this->dispatch('transport-requests-changed');
                    }),
                ActionGroup::make([
                    $this->addPassengersAction(),
                    $this->blockSeatsAction(),
                    $this->removePassengerAction(),
                ])
                    ->label(__('transport.crew'))
                    ->icon(LucideIcon::Users)
                    ->color('primary')
                    ->iconButton()
                    ->tooltip(__('transport.crew')),
                EditAction::make()
                    ->iconButton()
                    ->tooltip(__('transport.edit_offer'))
                    ->authorize(fn (TransportOffer $record): bool => Auth::user()?->can('update', $record) ?? false)
                    ->modalHeading(__('transport.edit_offer'))
                    ->schema($this->offerFormComponents())
                    ->using(function (TransportOffer $record, array $data): void {
                        $previousUserId = $record->user_id;
                        $record->update($this->withOwner($data, $previousUserId, $record->driver_race_profile_id));

                        app(TransportRequestService::class)->driverSaved($record, $this->currentUser(), $previousUserId);
                    })
                    ->after(fn () => $this->dispatch('transport-requests-changed')),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip(__('transport.delete_offer'))
                    ->authorize(fn (TransportOffer $record): bool => Auth::user()?->can('delete', $record) ?? false)
                    ->after(function (TransportOffer $record): void {
                        app(TransportRequestService::class)->cancelOffer($record, $this->currentUser());

                        $this->dispatch('transport-requests-changed');
                    }),
            ])
            ->emptyStateHeading(__('transport.empty_offers'))
            ->emptyStateDescription(__('transport.empty_offers_description'))
            ->emptyStateIcon(LucideIcon::Truck)
            ->emptyStateActions([
                $this->offerCreateAction(),
            ])
            ->paginated([10, 25, 50]);
    }

    private function addPassengersAction(): Action
    {
        return Action::make('addPassengers')
            ->label(__('transport.actions.add_passengers.label'))
            ->icon(LucideIcon::UserPlus)
            ->authorize(fn (TransportOffer $record): bool => $this->canManagePassengers($record))
            ->visible(fn (TransportOffer $record): bool => $record->maxRequestableSeats() > 0)
            ->modalHeading(__('transport.actions.add_passengers.modal_heading'))
            ->modalDescription(__('transport.actions.add_passengers.modal_description'))
            ->modalSubmitActionLabel(__('transport.actions.add_passengers.modal_submit'))
            ->schema(fn (TransportOffer $record): array => [
                $this->crewDirectionSelect($record)
                    ->afterStateUpdated(fn (Set $set): mixed => $set('race_profile_ids', [])),
                Select::make('race_profile_ids')
                    ->label(__('transport.racers'))
                    ->helperText(__('transport.racers_helper'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (Get $get): array => $this->passengerOptions(
                        app(TransportRequestService::class)->availablePassengers($this->sportEvent->id, $this->directionFrom($get, $record)),
                    ))
                    ->maxItems(fn (Get $get): int => $record->freeSeatsFor($this->directionFrom($get, $record)))
                    ->required(),
                Textarea::make('note')
                    ->label(__('transport.note'))
                    ->placeholder(__('transport.actions.add_passengers.note_placeholder'))
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(function (TransportOffer $record, array $data): void {
                $added = app(TransportRequestService::class)->addPassengers(
                    $record,
                    array_map(intval(...), array_values((array) $data['race_profile_ids'])),
                    TransportDirection::from((string) $data['direction']),
                    $this->currentUser(),
                    isset($data['note']) ? (string) $data['note'] : null,
                );

                $this->notifyCrewChange('add_passengers', $added !== null);
            });
    }

    private function blockSeatsAction(): Action
    {
        return Action::make('blockSeats')
            ->label(__('transport.actions.block_seats.label'))
            ->icon(LucideIcon::Lock)
            ->authorize(fn (TransportOffer $record): bool => $this->canManagePassengers($record))
            ->visible(fn (TransportOffer $record): bool => $record->maxRequestableSeats() > 0)
            ->modalHeading(__('transport.actions.block_seats.modal_heading'))
            ->modalDescription(__('transport.actions.block_seats.modal_description'))
            ->modalSubmitActionLabel(__('transport.actions.block_seats.modal_submit'))
            ->schema(fn (TransportOffer $record): array => [
                TextInput::make('note')
                    ->label(__('transport.blocked_for'))
                    ->placeholder(__('transport.blocked_for_placeholder'))
                    ->helperText(__('transport.blocked_for_helper'))
                    ->maxLength(255)
                    ->required(),
                $this->crewDirectionSelect($record),
                TextInput::make('seats')
                    ->label(__('transport.seats'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(fn (Get $get): int => $record->freeSeatsFor($this->directionFrom($get, $record)))
                    ->default(1)
                    ->required(),
            ])
            ->action(function (TransportOffer $record, array $data): void {
                $blocked = app(TransportRequestService::class)->blockSeats(
                    $record,
                    TransportDirection::from((string) $data['direction']),
                    (int) $data['seats'],
                    (string) $data['note'],
                    $this->currentUser(),
                );

                $this->notifyCrewChange('block_seats', $blocked !== null);
            });
    }

    private function removePassengerAction(): Action
    {
        return Action::make('removePassenger')
            ->label(__('transport.actions.remove_passenger.label'))
            ->icon(LucideIcon::UserMinus)
            ->color('danger')
            ->authorize(fn (TransportOffer $record): bool => $this->canManagePassengers($record))
            ->visible(fn (TransportOffer $record): bool => $record->crew()->isNotEmpty())
            ->modalHeading(__('transport.actions.remove_passenger.modal_heading'))
            ->modalDescription(__('transport.actions.remove_passenger.modal_description'))
            ->modalSubmitActionLabel(__('transport.actions.remove_passenger.modal_submit'))
            ->schema(fn (TransportOffer $record): array => [
                Select::make('transport_request_id')
                    ->label(__('transport.passenger'))
                    ->options($record->crew()->mapWithKeys(fn (TransportRequest $request): array => [
                        $request->id => $request->passengerName().' ('.$request->direction->label().')',
                    ])->all())
                    ->required(),
                $this->removalReasonField(),
            ])
            ->action(function (TransportOffer $record, array $data): void {
                $transportRequest = $record->requests()->find((int) $data['transport_request_id']);

                $removed = $transportRequest !== null && app(TransportRequestService::class)->removePassenger(
                    $transportRequest,
                    $this->currentUser(),
                    isset($data['reason']) ? (string) $data['reason'] : null,
                );

                $this->notifyCrewChange('remove_passenger', $removed);
            });
    }

    private function crewDirectionSelect(TransportOffer $offer): Select
    {
        return Select::make('direction')
            ->label(__('transport.direction'))
            ->options($this->directionOptionsFor($offer))
            ->default($offer->direction->value)
            ->live()
            ->required();
    }

    private function notifyCrewChange(string $action, bool $done): void
    {
        $notification = Notification::make();

        if ($done) {
            $notification->title(__('transport.actions.'.$action.'.notification_title'))->success();
        } else {
            $notification->title(__('transport.crew_changed_meanwhile'))->body(__('transport.crew_changed_meanwhile_body'))->danger();
        }

        $notification->send();

        $this->dispatch('transport-requests-changed');
    }

    /**
     * Direction currently picked in the form, falling back to the one of the offer.
     */
    private function directionFrom(Get $get, TransportOffer $offer): TransportDirection
    {
        $state = $get('direction');

        if ($state instanceof TransportDirection) {
            return $state;
        }

        return TransportDirection::tryFrom((string) $state) ?? $offer->direction;
    }

    /**
     * Entered racers of the current user still without a seat.
     *
     * @return array<int, string>
     */
    private function ownPassengerOptions(TransportDirection $direction): array
    {
        return $this->passengerOptions(
            app(TransportRequestService::class)
                ->availablePassengers($this->sportEvent->id, $direction)
                ->where('user_id', '=', Auth::id()),
        );
    }

    /**
     * @param Builder<UserRaceProfile> $query
     * @return array<int, string>
     */
    private function passengerOptions(Builder $query): array
    {
        return $query->get()
            ->mapWithKeys(fn (UserRaceProfile $raceProfile): array => [$raceProfile->id => $raceProfile->user_race_full_name])
            ->all();
    }

    private function canManagePassengers(TransportOffer $offer): bool
    {
        return Auth::user()?->can('managePassengers', $offer) ?? false;
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function offerCreateAction(): CreateAction
    {
        return CreateAction::make()
            ->model(TransportOffer::class)
            ->authorize(fn (): bool => Auth::user()?->can('create', TransportOffer::class) ?? false)
            ->label(__('transport.offer_transport'))
            ->modalHeading(__('transport.offer_transport'))
            ->icon('heroicon-o-plus')
            ->visible(fn (): bool => $this->canOfferTransport())
            ->schema($this->offerFormComponents())
            ->mutateDataUsing(function (array $data): array {
                $data['sport_event_id'] = $this->sportEvent->id;

                return $this->withOwner($data, (int) Auth::id());
            })
            ->after(function (TransportOffer $record): void {
                // The one who creates the offer is not a replaced driver, so they are not informed.
                app(TransportRequestService::class)->driverSaved($record, $this->currentUser(), $this->currentUser()->id);

                $this->dispatch('transport-requests-changed');
            });
    }

    /**
     * Formulář nabídky dopravy.
     *
     * @return array<int, \Filament\Forms\Components\Field>
     */
    private function offerFormComponents(): array
    {
        $defaultVehicle = $this->defaultVehicle();

        return [
            Select::make('direction')
                ->label(__('transport.direction'))
                ->options(TransportDirection::enumArray())
                ->default(TransportDirection::Both->value)
                ->live()
                ->required(),
            Select::make('driver_race_profile_id')
                ->label(__('transport.driver_racer'))
                ->options(fn (Get $get, ?TransportOffer $record): array => $this->driverOptions($record, $get('direction')))
                ->default(fn (): ?int => $this->defaultDriver())
                ->searchable()
                ->live()
                ->visible(fn (Get $get, ?TransportOffer $record): bool => $this->driverOptions($record, $get('direction')) !== [])
                ->placeholder(__('transport.driver_racer_placeholder'))
                ->helperText(fn (?TransportOffer $record): string => match (true) {
                    ! $this->canManageClubTransport() => __('transport.driver_racer_helper'),
                    $record?->driver_race_profile_id !== null => __('transport.driver_racer_manager_edit_helper'),
                    default => __('transport.driver_racer_manager_helper'),
                }),
            Select::make('vehicle_id')
                ->label(__('transport.vehicle'))
                ->options(fn (Get $get, ?TransportOffer $record): array => $this->vehicleOptions($record, $get('driver_race_profile_id')))
                ->default($defaultVehicle?->id)
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, ?string $state): void {
                    $vehicle = Vehicle::query()->find((int) $state);
                    if ($vehicle !== null) {
                        $set('seats_offered', $this->passengerSeats($vehicle));
                    }
                }),
            TextInput::make('departure_place')
                ->label(__('transport.departure_place'))
                ->required()
                ->maxLength(255),
            Textarea::make('note')
                ->label(__('transport.offer_note'))
                ->placeholder(__('transport.offer_note_placeholder'))
                ->rows(2)
                ->maxLength(1000),
            TextInput::make('seats_offered')
                ->label(__('transport.seats_offered'))
                ->numeric()
                ->minValue(1)
                ->maxValue(100)
                ->default($defaultVehicle !== null ? $this->passengerSeats($defaultVehicle) : null)
                ->required(),
            TextInput::make('distance_km')
                ->label(__('transport.distance_km'))
                ->numeric()
                ->minValue(1)
                ->suffix(__('transport.distance_km_suffix')),
            TextInput::make('contribution')
                ->label(__('transport.contribution'))
                ->numeric()
                ->minValue(0)
                ->suffix(__('transport.contribution_suffix'))
                ->helperText(__('transport.contribution_helper')),
        ];
    }

    /**
     * Racers who may sit behind the wheel: a transport manager picks from all entered racers without a seat,
     * anybody else from the racers of the account offering the car.
     *
     * @return array<int, string>
     */
    private function driverOptions(?TransportOffer $offer, mixed $direction): array
    {
        $options = $this->passengerOptions(
            TransportOverview::enteredRacers($this->sportEvent->id)
                ->where('user_id', '=', $offer->user_id ?? Auth::id())
                ->orderBy('last_name')
                ->orderBy('first_name'),
        );

        // The current driver may have cancelled their entry and still drive
        if ($offer?->driverRaceProfile !== null) {
            $options[$offer->driverRaceProfile->id] ??= $offer->driverRaceProfile->user_race_full_name;
        }

        if (! $this->canManageClubTransport()) {
            return $options;
        }

        $direction = $direction instanceof TransportDirection ? $direction : TransportDirection::tryFrom((string) $direction);

        return $options + $this->passengerOptions(app(TransportRequestService::class)->availablePassengers(
            $this->sportEvent->id,
            $direction ?? TransportDirection::Both,
        ));
    }

    /**
     * The only entered racer of the current account; with more of them there is no telling who drives.
     */
    private function defaultDriver(): ?int
    {
        $ids = TransportOverview::enteredRacers($this->sportEvent->id)->where('user_id', '=', Auth::id())->pluck('id');

        return $ids->count() === 1 ? $ids->first() : null;
    }

    /**
     * The offer belongs to the account of its driver: they get the e-mails and manage the passengers.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function withOwner(array $data, int $ownerId, ?int $previousDriverId = null): array
    {
        $data['user_id'] = $ownerId;

        // The field is missing in the data when there is nobody to pick from
        if (! $this->canManageClubTransport() || ! array_key_exists('driver_race_profile_id', $data)) {
            return $data;
        }

        $driver = UserRaceProfile::query()->whereKey($data['driver_race_profile_id'])->first();

        if ($driver !== null) {
            $data['user_id'] = $driver->user_id;
        } elseif ($previousDriverId !== null) {
            // The named driver was taken off, so the car goes to the manager until somebody else drives
            $data['user_id'] = (int) Auth::id();
        }

        return $data;
    }

    /**
     * Seats of the vehicle without the one of the driver.
     */
    private function passengerSeats(Vehicle $vehicle): int
    {
        return max(1, $vehicle->seats - 1);
    }

    /**
     * Výchozí vozidlo přihlášeného uživatele, kterým se předvyplní nabídka.
     */
    private function defaultVehicle(): ?Vehicle
    {
        return Vehicle::query()
            ->ownedBy((int) Auth::id())
            ->active()
            ->default()
            ->first();
    }

    /**
     * Vehicles for the offer: active ones of the current user, the vehicle already offered, and for
     * a transport manager also those of the picked driver and the club ones (if the event allows them).
     *
     * @return array<int, string>
     */
    private function vehicleOptions(?TransportOffer $offer, mixed $driverRaceProfileId): array
    {
        $ownerIds = [(int) Auth::id()];

        if ($this->canManageClubTransport() && filled($driverRaceProfileId)) {
            $ownerIds[] = (int) UserRaceProfile::query()->whereKey($driverRaceProfileId)->value('user_id');
        }

        $vehicles = Vehicle::query()->whereIn('user_id', $ownerIds)->active()->orderBy('name')->get();

        if ($this->sportEvent->transport_type->allowsClubVehicles() && $this->canManageClubTransport()) {
            $vehicles = $vehicles->concat(Vehicle::query()->club()->active()->orderBy('name')->get());
        }

        if ($offer?->vehicle !== null) {
            $vehicles = $vehicles->push($offer->vehicle);
        }

        return $vehicles
            ->mapWithKeys(fn (Vehicle $vehicle): array => [
                $vehicle->id => $vehicle->isClubVehicle() ? __('transport.club_vehicle_prefix').' '.$vehicle->name : $vehicle->name,
            ])
            ->all();
    }

    /**
     * Směry, o které lze v dané nabídce požádat.
     *
     * @return array<string, string>
     */
    private function directionOptionsFor(TransportOffer $offer): array
    {
        return array_filter(
            TransportDirection::enumArray(),
            fn (string $value): bool => $offer->direction->overlaps(TransportDirection::from($value))
                && ($offer->direction === TransportDirection::Both || TransportDirection::from($value) !== TransportDirection::Both),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Re-renders the offers table (free seats) and the tab badge when
     * requests change elsewhere on the page.
     */
    #[On('transport-requests-changed')]
    public function refreshOffers(): void
    {
    }

    private function canOfferTransport(): bool
    {
        if ($this->sportEvent->transport_type === SportEventTransportType::ClubOnly) {
            return $this->canManageClubTransport();
        }

        return true;
    }

    private function canManageClubTransport(): bool
    {
        return Auth::user()?->hasRole(AppRoles::transportManagers()) ?? false;
    }

    public function render(): View
    {
        // Keeps the badge on the "Transport" tab (outside this component) in sync.
        $this->dispatch('transport-free-seats-changed', count: TransportOffer::totalFreeSeatsForEvent($this->sportEvent->id));

        /** @var view-string $template */
        $template = 'livewire.sport-event.transport-list';

        return view($template);
    }
}
