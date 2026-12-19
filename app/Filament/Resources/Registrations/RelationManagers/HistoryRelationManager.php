<?php

namespace App\Filament\Resources\Registrations\RelationManagers;

use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Who changed this registration (and its payments), and how.
 */
class HistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'history';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('History');
    }

    public function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table, forOneRecord: true);
    }
}
