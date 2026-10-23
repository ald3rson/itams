<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SurveyPerformanceResource\Pages;
use App\Models\ClientSatisfactionSurvey;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class SurveyPerformanceResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    
    protected static ?string $navigationGroup = 'Administration';
    
    protected static ?string $navigationLabel = 'CSM Performance';
    
    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        // Only allow admin and ticket_admin to access this resource
        return auth()->user()->hasRole(['super_admin', 'ticket_admin']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->whereHas('evaluationSurveys');
            
        // If user is super_admin, they can see all users' performance
        if (auth()->user()->hasRole('super_admin')) {
            return $query;
        }
        
        // If user is admin or ticket_admin, they can only see their own performance
        return $query->where('id', auth()->id());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // View-only form for technicians
                Forms\Components\Section::make('Technician Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->disabled(),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->disabled(),
                        Forms\Components\TextInput::make('bureau')
                            ->label('Bureau')
                            ->disabled(),
                        Forms\Components\TextInput::make('section')
                            ->label('Section')
                            ->disabled(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Survey Statistics')
                    ->schema([
                        Forms\Components\Placeholder::make('total_surveys')
                            ->label('Total Surveys')
                            ->content(function ($record) {
                                return $record->evaluationSurveys()->count();
                            }),
                        Forms\Components\Placeholder::make('manual_surveys')
                            ->label('Manual Surveys')
                            ->content(function ($record) {
                                return $record->evaluationSurveys()->where('is_auto_generated', false)->count();
                            }),
                        Forms\Components\Placeholder::make('auto_surveys')
                            ->label('Auto-Generated Surveys')
                            ->content(function ($record) {
                                return $record->evaluationSurveys()->where('is_auto_generated', true)->count();
                            }),
                        Forms\Components\Placeholder::make('resolved_tickets')
                            ->label('Resolved Tickets')
                            ->content(function ($record) {
                                return $record->assignedTickets()->whereNotNull('resolved_at')->count();
                            }),
                    ])
                    ->columns(4),
                
                Forms\Components\Section::make('Performance Metrics')
                    ->schema([
                        Forms\Components\Placeholder::make('responsiveness_score')
                            ->label('Responsiveness Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'responsiveness'));
                            }),
                        Forms\Components\Placeholder::make('reliability_score')
                            ->label('Reliability Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'reliability'));
                            }),
                        Forms\Components\Placeholder::make('access_score')
                            ->label('Access & Facilities Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'access_and_facilities'));
                            }),
                        Forms\Components\Placeholder::make('communication_score')
                            ->label('Communication Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'communication'));
                            }),
                        Forms\Components\Placeholder::make('integrity_score')
                            ->label('Integrity Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'integrity'));
                            }),
                        Forms\Components\Placeholder::make('assurance_score')
                            ->label('Assurance Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'assurance'));
                            }),
                        Forms\Components\Placeholder::make('outcome_score')
                            ->label('Outcome Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateScorePerSQD($record, 'outcome'));
                            }),
                        Forms\Components\Placeholder::make('overall_score')
                            ->label('Overall Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateOverallScore($record));
                            }),
                    ])
                    ->columns(4),
                
                Forms\Components\Section::make('Manual Survey Metrics')
                    ->schema([
                        Forms\Components\Placeholder::make('manual_overall_score')
                            ->label('Manual Survey Overall Score')
                            ->content(function ($record) {
                                return self::formatPercentage(self::calculateOverallScore($record, false));
                            }),
                        Forms\Components\Placeholder::make('response_rate')
                            ->label('Response Rate')
                            ->content(function ($record) {
                                $resolvedCount = $record->assignedTickets()->whereNotNull('resolved_at')->count();
                                if ($resolvedCount === 0) {
                                    return '0%';
                                }
                                
                                $manualCount = $record->evaluationSurveys()->where('is_auto_generated', false)->count();
                                return round(($manualCount / $resolvedCount) * 100) . '%';
                            }),
                    ])
                    ->columns(2),
            ]);
    }

public static function table(Table $table): Table
    {
        $isSuperAdmin = auth()->user()->hasRole('super_admin');
        
        $tableColumns = [
            Tables\Columns\TextColumn::make('name')
                ->label('Technician')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('bureau')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('section')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('overall_score')
                ->label('Overall Score')
                ->state(function (User $record) {
                    return self::formatPercentage(self::calculateOverallScore($record));
                })
                ->sortable(query: function (Builder $query, string $direction): Builder {
                    // This is a simplified version - we'd need a more complex query to accurately
                    // implement the formula shown in the image
                    return $query
                        ->leftJoin('client_satisfaction_surveys', 'users.id', '=', 'client_satisfaction_surveys.technician_id')
                        ->select(
                            'users.*',
                            DB::raw('
                                (
                                    COUNT(CASE WHEN (responsiveness = 5 OR responsiveness = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (reliability = 5 OR reliability = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (access_and_facilities = 5 OR access_and_facilities = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (communication = 5 OR communication = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (integrity = 5 OR integrity = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (assurance = 5 OR assurance = 4) THEN 1 END) +
                                    COUNT(CASE WHEN (outcome = 5 OR outcome = 4) THEN 1 END)
                                ) / 
                                (
                                    COUNT(CASE WHEN responsiveness IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN reliability IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN access_and_facilities IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN communication IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN integrity IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN assurance IS NOT NULL THEN 1 END) +
                                    COUNT(CASE WHEN outcome IS NOT NULL THEN 1 END)
                                ) as overall_score
                            ')
                        )
                        ->groupBy('users.id')
                        ->orderBy('overall_score', $direction);
                }),
            Tables\Columns\TextColumn::make('responsiveness_score')
                ->label('Responsiveness')
                ->state(function (User $record) {
                    return self::formatPercentage(self::calculateScorePerSQD($record, 'responsiveness'));
                }),
            Tables\Columns\TextColumn::make('reliability_score')
                ->label('Reliability')
                ->state(function (User $record) {
                    return self::formatPercentage(self::calculateScorePerSQD($record, 'reliability'));
                }),
            Tables\Columns\TextColumn::make('communication_score')
                ->label('Communication')
                ->state(function (User $record) {
                    return self::formatPercentage(self::calculateScorePerSQD($record, 'communication'));
                }),
            Tables\Columns\TextColumn::make('survey_count')
                ->label('Total Surveys')
                ->state(function (User $record) {
                    return $record->evaluationSurveys()->count();
                })
                ->sortable(query: function (Builder $query, string $direction): Builder {
                    return $query
                        ->leftJoin('client_satisfaction_surveys', 'users.id', '=', 'client_satisfaction_surveys.technician_id')
                        ->select('users.*', DB::raw('COUNT(client_satisfaction_surveys.id) as survey_count'))
                        ->groupBy('users.id')
                        ->orderBy('survey_count', $direction);
                }),
            Tables\Columns\TextColumn::make('auto_survey_count')
                ->label('Auto Surveys')
                ->state(function (User $record) {
                    return $record->evaluationSurveys()->where('is_auto_generated', true)->count();
                }),
            Tables\Columns\TextColumn::make('manual_survey_count')
                ->label('Manual Surveys')
                ->state(function (User $record) {
                    return $record->evaluationSurveys()->where('is_auto_generated', false)->count();
                }),
        ];
        
        $tableFilters = [];
        
        // Only show filters for super_admin
        if ($isSuperAdmin) {
            $tableFilters = [
                Tables\Filters\SelectFilter::make('bureau')
                    ->options(function() {
                        return User::whereHas('evaluationSurveys')
                            ->distinct()
                            ->pluck('bureau', 'bureau')
                            ->toArray();
                    }),
                Tables\Filters\SelectFilter::make('section')
                    ->options(function() {
                        return User::whereHas('evaluationSurveys')
                            ->distinct()
                            ->pluck('section', 'section')
                            ->toArray();
                    }),
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereHas(
                                    'evaluationSurveys',
                                    fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $date)
                                )
                            )
                            ->when(
                                $data['created_until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereHas(
                                    'evaluationSurveys',
                                    fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $date)
                                )
                            );
                    }),
            ];
        } else {
            // For non-super-admin users, only show date filter
            $tableFilters = [
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereHas(
                                    'evaluationSurveys',
                                    fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $date)
                                )
                            )
                            ->when(
                                $data['created_until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereHas(
                                    'evaluationSurveys',
                                    fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $date)
                                )
                            );
                    }),
            ];
        }
        
        return $table
            ->columns($tableColumns)
            ->filters($tableFilters)
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSurveyPerformance::route('/'),
            'view' => Pages\ViewSurveyPerformance::route('/{record}'),
        ];
    }
    
    /**
     * Calculate the Score per SQD as per the formula:
     * (Number of Strongly Agree answers + Number of Agree answers) / (Total number of respondents - Number of N/A answers)
     *
     * Assuming: 5 = Strongly Agree, 4 = Agree, NULL = N/A
     */
    protected static function calculateScorePerSQD(User $user, string $field, bool $includeAutoGenerated = true): float
    {
        $query = $user->evaluationSurveys();
        
        if (!$includeAutoGenerated) {
            $query->where('is_auto_generated', false);
        }
        
        $surveys = $query->get();
        
        if ($surveys->isEmpty()) {
            return 0;
        }
        
        // Count Strongly Agree (5) and Agree (4) responses
        $positiveResponses = $surveys->filter(function ($survey) use ($field) {
            return $survey->{$field} == 5 || $survey->{$field} == 4;
        })->count();
        
        // Count total excluding N/A (NULL) responses
        $totalExcludingNA = $surveys->filter(function ($survey) use ($field) {
            return $survey->{$field} !== null;
        })->count();
        
        if ($totalExcludingNA === 0) {
            return 0;
        }
        
        return $positiveResponses / $totalExcludingNA;
    }
    
    /**
     * Calculate the Overall Score as per the formula:
     * Number of respondents with Strongly Agree or Agree answers in all SQDs / Total number of respondents
     *
     * Assuming: 5 = Strongly Agree, 4 = Agree
     */
    protected static function calculateOverallScore(User $user, bool $includeAutoGenerated = true): float
    {
        $query = $user->evaluationSurveys();
        
        if (!$includeAutoGenerated) {
            $query->where('is_auto_generated', false);
        }
        
        $surveys = $query->get();
        
        if ($surveys->isEmpty()) {
            return 0;
        }
        
        // Fields to check
        $fields = [
            'responsiveness',
            'reliability',
            'access_and_facilities',
            'communication',
            'integrity',
            'assurance',
            'outcome'
        ];
        
        // Count respondents who answered Strongly Agree or Agree to all questions they answered
        $respondentsWithAllPositive = $surveys->filter(function ($survey) use ($fields) {
            foreach ($fields as $field) {
                // If the field has a value and it's not 4 or 5, then this survey doesn't meet criteria
                if ($survey->{$field} !== null && $survey->{$field} != 4 && $survey->{$field} != 5) {
                    return false;
                }
            }
            return true;
        })->count();
        
        return $respondentsWithAllPositive / $surveys->count();
    }
    
    /**
     * Format percentage for display according to the scoring system:
     * Below 60.0% = Poor
     * 60.0% to 79.9% = Fair
     * 80.0% to 89.9% = Satisfactory
     * 90.0% to 94.9% = Very Satisfactory
     * 95.0% to 100% = Outstanding
     */
    protected static function formatPercentage(float $value): string
    {
        $percentage = round($value * 100, 2);
        
        // Add rating text based on percentage ranges
        $rating = match(true) {
            $percentage >= 95.0 => 'Outstanding',
            $percentage >= 90.0 => 'Very Satisfactory',
            $percentage >= 80.0 => 'Satisfactory',
            $percentage >= 60.0 => 'Fair',
            default => 'Poor',
        };
        
        return $percentage . '% (' . $rating . ')';
    }
}