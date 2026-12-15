<?php

namespace App\Filament\Resources\Sights\Tables;

use App\Filament\Resources\Sights\Schemas\SightForm;
use App\Models\DayBlock;
use App\Models\Sight;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SightsTable
{
    /** @param  string  $kind  'sight', 'activity' or 'complimentary' */
    public static function configure(Table $table, string $kind = 'sight'): Table
    {
        $blocks = DayBlock::all(['code', 'name', 'sight_ids']);
        $isSight = $kind === 'sight';
        $comp = $kind === 'complimentary';

        $unmark = fn () => Action::make('unmark')->label('Remove')->icon('heroicon-o-minus-circle')->color('danger')
            ->requiresConfirmation()->modalHeading('Remove from complimentary activities?')
            ->modalDescription('It stays in the Activities list and is no longer printed on the Complimentary activities page.')
            ->action(fn (Sight $r) => $r->update(['is_complimentary' => false]));

        return $table->defaultSort('sort')
            ->modifyQueryUsing(fn ($query) => $query->orderBy('place_id'))
            ->columns(array_values(array_filter([
                $isSight ? null : ImageColumn::make('photo')->label('Photo')->disk('site')->imageHeight(40),
                TextColumn::make('name')->searchable()->sortable()->wrap(),
                TextColumn::make('description')->label('Short line')->wrap()->visible($comp)->placeholder('—'),
                TextColumn::make('place.name')->label('Place')->placeholder('Any island')->visible(! $comp),
                TextColumn::make('auto')->label('Auto-selected on')->wrap()->placeholder('Not automatic')->visible(! $comp)
                    ->state(fn (Sight $r) => $blocks->filter(fn ($b) => in_array((string) $r->id, array_map('strval', $b->sight_ids ?? []), true))
                        ->pluck('name')->implode(', ') ?: null),
                $kind === 'activity' ? IconColumn::make('is_complimentary')->boolean()->label('Complimentary') : null,
                TextColumn::make('sort')->sortable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])))
            ->filters(array_values(array_filter([
                $isSight ? SelectFilter::make('place_id')->label('Place')->relationship('place', 'name') : null,
                $kind === 'activity' ? TernaryFilter::make('is_complimentary')->label('Complimentary') : null,
            ])))
            ->headerActions($comp ? [
                Action::make('addExisting')->label('Add from Activities')->icon('heroicon-o-plus')
                    ->modalHeading('Make an activity complimentary')
                    ->schema([
                        Select::make('id')->label('Activity')->required()->searchable()
                            ->options(fn () => Sight::where('type', 'activity')->where('is_complimentary', false)->orderBy('name')->pluck('name', 'id')),
                        SightForm::photo()->required(),
                        SightForm::description(),
                    ])
                    ->action(function (array $data) {
                        Sight::whereKey($data['id'])->update(['is_complimentary' => true, 'photo' => $data['photo'], 'description' => $data['description'] ?? null]);
                        Notification::make()->title('Added to the Complimentary activities page.')->success()->send();
                    }),
            ] : [])
            ->recordActions($comp ? [EditAction::make(), $unmark()] : [EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make($comp
                ? [BulkAction::make('unmarkAll')->label('Remove from complimentary')->color('danger')->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['is_complimentary' => false]))]
                : [DeleteBulkAction::make()])]);
    }
}
