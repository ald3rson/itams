<?php

namespace App\Filament\Widgets;

use App\Models\ClientSatisfactionSurvey;
use App\Models\Ticket;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class CsmPerformanceWidget extends BaseWidget
{
    protected static ?string $pollingInterval = null; // Disable auto-refresh
    
    protected function getStats(): array
    {
        // Get current user if they're a technician
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super_admin', 'admin', 'ticket_admin']);
        
        // Get total surveys
        $totalSurveys = ClientSatisfactionSurvey::count();
        $manualSurveys = ClientSatisfactionSurvey::where('is_auto_generated', false)->count();
        $autoSurveys = ClientSatisfactionSurvey::where('is_auto_generated', true)->count();
        
        // Get overall average rating
        $overallRating = $this->calculateOverallRating();
        
        // Get department/section performance - highest section average
        $topSection = $this->getTopPerformingSection();
        
        // Individual performance stats (if applicable)
        if (!$isAdmin) {
            $userRating = $this->calculateUserRating($user->id);
            $userSurveys = ClientSatisfactionSurvey::where('technician_id', $user->id)->count();
            $userAutoSurveys = ClientSatisfactionSurvey::where('technician_id', $user->id)
                ->where('is_auto_generated', true)
                ->count();
            $userTickets = Ticket::where('assigned_to_id', $user->id)
                ->whereNotNull('resolved_at')
                ->count();
            
            return [
                Stat::make('Your Rating', number_format($userRating, 2) . ' / 5')
                    ->description('Based on ' . $userSurveys . ' surveys (' . $userAutoSurveys . ' auto)')
                    ->descriptionIcon('heroicon-m-star')
                    ->color($this->getRatingColor($userRating)),
                    
                Stat::make('Survey Response Rate', $this->calculateResponseRate($userSurveys, $userTickets))
                    ->description('From ' . $userTickets . ' resolved tickets')
                    ->descriptionIcon('heroicon-m-document-check')
                    ->color('gray'),
                    
                Stat::make('Overall System Rating', number_format($overallRating, 2) . ' / 5')
                    ->description('Based on ' . $totalSurveys . ' surveys (' . $autoSurveys . ' auto)')
                    ->descriptionIcon('heroicon-m-chart-bar')
                    ->color($this->getRatingColor($overallRating)),
            ];
        }
        
        // Admin stats
        return [
            Stat::make('Average Satisfaction Rating', number_format($overallRating, 2) . ' / 5')
                ->description('Based on ' . $totalSurveys . ' surveys (' . $autoSurveys . ' auto)')
                ->descriptionIcon('heroicon-m-star')
                ->color($this->getRatingColor($overallRating)),
                
            Stat::make('Top Performing Section', $topSection['name'] ?? 'N/A')
                ->description(isset($topSection['rating']) ? number_format($topSection['rating'], 2) . ' / 5' : 'No data')
                ->descriptionIcon('heroicon-m-trophy')
                ->color('success'),
                
            Stat::make('Manual Survey Count', $manualSurveys)
                ->description($this->calculateSystemResponseRate())
                ->descriptionIcon('heroicon-m-document-check')
                ->color('gray'),
        ];
    }
    
    private function calculateOverallRating(): float
    {
        $surveys = ClientSatisfactionSurvey::select(
            DB::raw('
                ROUND(
                    (AVG(responsiveness) + 
                    AVG(reliability) + 
                    AVG(access_and_facilities) + 
                    AVG(communication) + 
                    AVG(integrity) + 
                    AVG(assurance) + 
                    AVG(outcome)) / 7, 2
                ) as overall_rating
            ')
        )->first();
        
        return $surveys->overall_rating ?? 0;
    }
    
    private function calculateUserRating(int $userId): float
    {
        $surveys = ClientSatisfactionSurvey::where('technician_id', $userId)
            ->select(
                DB::raw('
                    ROUND(
                        (AVG(responsiveness) + 
                        AVG(reliability) + 
                        AVG(access_and_facilities) + 
                        AVG(communication) + 
                        AVG(integrity) + 
                        AVG(assurance) + 
                        AVG(outcome)) / 7, 2
                    ) as overall_rating
                ')
            )->first();
        
        return $surveys->overall_rating ?? 0;
    }
    
    private function getTopPerformingSection(): array
    {
        $result = DB::table('users')
            ->join('client_satisfaction_surveys', 'users.id', '=', 'client_satisfaction_surveys.technician_id')
            ->select(
                'users.section',
                DB::raw('
                    ROUND(
                        (AVG(responsiveness) + 
                        AVG(reliability) + 
                        AVG(access_and_facilities) + 
                        AVG(communication) + 
                        AVG(integrity) + 
                        AVG(assurance) + 
                        AVG(outcome)) / 7, 2
                    ) as overall_rating
                ')
            )
            ->whereNotNull('users.section')
            ->groupBy('users.section')
            ->orderBy('overall_rating', 'desc')
            ->first();
        
        if (!$result) {
            return [];
        }
        
        return [
            'name' => $result->section,
            'rating' => $result->overall_rating,
        ];
    }
    
    private function calculateResponseRate(int $surveys, int $tickets): string
    {
        if ($tickets === 0) {
            return '0%';
        }
        
        return round(($surveys / $tickets) * 100) . '%';
    }
    
    private function calculateSystemResponseRate(): string
    {
        $closedTickets = Ticket::whereNotNull('resolved_at')->count();
        $surveys = ClientSatisfactionSurvey::count();
        
        if ($closedTickets === 0) {
            return '0%';
        }
        
        return round(($surveys / $closedTickets) * 100) . '%';
    }
    
    private function getRatingColor(float $rating): string
    {
        return match(true) {
            $rating >= 4.5 => 'success',
            $rating >= 4.0 => 'success',
            $rating >= 3.5 => 'warning',
            $rating >= 3.0 => 'warning',
            $rating >= 2.0 => 'danger',
            default => 'danger',
        };
    }
}