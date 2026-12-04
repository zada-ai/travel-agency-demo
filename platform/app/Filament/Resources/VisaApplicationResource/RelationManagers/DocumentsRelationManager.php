<?php

namespace App\Filament\Resources\VisaApplicationResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Lets reviewers see, download and verify/reject the documents a customer
 * uploaded against a visa application. The same manager is reused on package
 * registrations (shared, polymorphic Document model).
 */
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Uploaded documents';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => str_replace('_', ' ', $state)),
                Tables\Columns\TextColumn::make('original_name')
                    ->label('File')
                    ->limit(40),
                Tables\Columns\TextColumn::make('size')
                    ->formatStateUsing(fn (?int $state) => $state ? round($state / 1024) . ' KB' : '—'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime('Y-m-d H:i'),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record) => route('documents.download', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('verify')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status !== 'verified')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update([
                        'status' => 'verified',
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                    ])),
                Tables\Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status !== 'rejected')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update([
                        'status' => 'rejected',
                        'verified_by' => Auth::id(),
                        'verified_at' => now(),
                    ])),
            ])
            ->headerActions([])
            ->bulkActions([]);
    }
}
