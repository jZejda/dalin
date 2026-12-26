<?php

declare(strict_types=1);

namespace App\Filament\Clusters\Other\Resources\UserRaceProfiles\Pages;

use App\Enums\SiSyncStatus;
use App\Filament\Clusters\Other\Resources\UserRaceProfiles\UserRaceProfileResource;
use App\Filament\Support\SiChipModalText;
use App\Models\UserRaceProfile;
use App\Services\SiChips\OrisSiClient;
use App\Services\SiChips\OrisSiException;
use App\Services\SiChips\SiChipComparator;
use App\Services\SiChips\SiChipComparison;
use App\Services\SiChips\SiChipData;
use App\Services\SiChips\SiChipPusher;
use CodeWithDennis\FilamentLucideIcons\Enums\LucideIcon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Throwable;

class EditUserRaceProfile extends EditRecord
{
    protected static string $resource = UserRaceProfileResource::class;

    private ?SiChipComparison $siComparison = null;

    private bool $siComparisonLoaded = false;

    private ?string $chipsBeforeSave = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->siDiffersCallout(),
                $this->siNotLinkedCallout(),
                $this->getFormContentComponent(),
                $this->getRelationManagersContentComponent(),
            ]);
    }

    private function siDiffersCallout(): Callout
    {
        return Callout::make(__('si-chip.profile.differs_heading'))
            ->warning()
            ->icon(LucideIcon::TriangleAlert)
            ->visible(fn (): bool => $this->siComparison()?->status->isDifference() === true)
            ->description(fn (): string => trim(__('si-chip.profile.differs_notice', [
                'oris' => $this->chipLabels($this->siComparison()->orisChips ?? []),
                'dalin' => $this->chipLabels($this->siComparison()->dalinChips ?? []),
            ]).' '.$this->siComparison()?->pushBlockedReason()))
            ->actions([
                $this->syncSiToOrisAction()->button(),
            ]);
    }

    private function siNotLinkedCallout(): Callout
    {
        return Callout::make(__('si-chip.profile.not_linked_heading'))
            ->icon(LucideIcon::Unlink)
            ->visible(fn (): bool => $this->siComparison()?->status === SiSyncStatus::NotLinked)
            ->description(__('si-chip.profile.not_linked_description'));
    }

    protected function beforeSave(): void
    {
        $this->chipsBeforeSave = $this->chipSignature();
    }

    /**
     * After a change of the chips offer to bring ORIS up to date as well.
     */
    protected function afterSave(): void
    {
        $profile = $this->profile();
        $profile->unsetRelation('chips');

        // Saving e.g. a phone number must not cost an ORIS round trip.
        if ($this->chipSignature() === $this->chipsBeforeSave) {
            return;
        }

        // The member is deciding right now, so show what ORIS really holds, not a cached list.
        app(OrisSiClient::class)->forget();
        $this->siComparisonLoaded = false;

        $comparison = $this->siComparison();

        // When ORIS would refuse the write, the callout says what to fill in instead of asking.
        if ($comparison?->canPushToOris() === true && $comparison->pushBlockedReason() === null) {
            $this->mountAction('syncSiToOris');
        }
    }

    /**
     * Resolved by name: from the callout button and right after saving.
     */
    protected function syncSiToOrisAction(): Action
    {
        return Action::make('syncSiToOris')
            ->label(__('si-chip.profile.sync_action'))
            ->icon(LucideIcon::ArrowUpFromLine)
            ->color('gray')
            ->visible(fn (): bool => $this->siComparison()?->canPushToOris() === true)
            ->disabled(fn (): bool => $this->siComparison()?->pushBlockedReason() !== null)
            ->requiresConfirmation()
            ->modalHeading(__('si-chip.profile.modal_heading'))
            ->modalContent(fn (): View => SiChipModalText::make(
                [
                    ['label' => __('si-chip.profile.modal_oris'), 'chips' => $this->chipLabelList($this->siComparison()->orisChips ?? []), 'overwritten' => true],
                    ['label' => __('si-chip.profile.modal_dalin'), 'chips' => $this->chipLabelList($this->siComparison()->dalinChips ?? [])],
                ],
                note: __('si-chip.profile.modal_note'),
            ))
            ->modalSubmitActionLabel(__('si-chip.profile.modal_submit'))
            ->modalCancelActionLabel(__('si-chip.profile.modal_cancel'))
            ->action(function (): void {
                try {
                    app(SiChipPusher::class)->push($this->profile());
                } catch (OrisSiException $e) {
                    Notification::make()
                        ->title(__('si-chip.profile.notification_failed'))
                        ->body($e->getMessage())
                        ->danger()
                        ->persistent()
                        ->send();

                    return;
                }

                $this->siComparisonLoaded = false;

                Notification::make()
                    ->title(__('si-chip.profile.notification_title'))
                    ->success()
                    ->send();
            });
    }

    /**
     * Comparison with ORIS, or null when ORIS is not available.
     */
    private function siComparison(): ?SiChipComparison
    {
        if ($this->siComparisonLoaded) {
            return $this->siComparison;
        }

        $this->siComparisonLoaded = true;
        $this->siComparison = null;

        if (! app(OrisSiClient::class)->isConfigured()) {
            return null;
        }

        try {
            $comparison = app(SiChipPusher::class)->compare($this->profile());
        } catch (OrisSiException) {
            return null;
        } catch (Throwable $e) {
            // The ORIS sync is an optional extra - it must never break the profile page.
            report($e);

            return null;
        }

        return $this->siComparison = $comparison;
    }

    /**
     * Fingerprint of the chips as Dalin holds them (reads the relation again).
     */
    private function chipSignature(): string
    {
        $profile = $this->profile();
        $profile->unsetRelation('chips');

        return implode('|', array_map(
            fn (SiChipData $chip): string => $chip->key(),
            (new SiChipComparator())->dalinChips($profile),
        ));
    }

    private function profile(): UserRaceProfile
    {
        /** @var UserRaceProfile $profile */
        $profile = $this->getRecord();

        return $profile;
    }

    /**
     * @param  list<SiChipData>  $chips
     * @return list<string>
     */
    private function chipLabelList(array $chips): array
    {
        return array_map(fn (SiChipData $chip): string => $chip->label(), $chips);
    }

    /**
     * @param  list<SiChipData>  $chips
     */
    private function chipLabels(array $chips): string
    {
        return $chips === [] ? '—' : implode(', ', $this->chipLabelList($chips));
    }
}
