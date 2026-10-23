<?php
namespace App\Filament\Resources\ServiceRequestResource\Pages;
use App\Filament\Resources\ServiceRequestResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions\Action;
use App\Models\TicketStatus;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Filament\Forms;

class ViewServiceRequest extends ViewRecord
{
    protected static string $resource = ServiceRequestResource::class;
    
    protected function getHeaderActions(): array
    {
        return [
            Action::make('closeTicket')
                ->label('Close Ticket')
                ->color('danger')
                ->button()
                ->requiresConfirmation()
                ->modalWidth('6xl')
                ->modalHeading('Close Ticket & Provide Feedback')
                ->modalDescription(fn () =>
                    'Please take a moment to rate your experience with this ticket (#' . $this->record->job_order_no . ') ' .
                    ($this->record->assignee ? 'handled by ' . $this->record->assignee->name . ' (' . ($this->record->assignee->section ?? 'Support') . ')' : '') . '.'
                )
                ->modalSubmitActionLabel('Submit & Close Ticket')
                
                ->form([
                    // Service Quality Dimensions section
                    Forms\Components\Section::make('Service Quality Dimensions')
                        ->description('Please rate your experience with our service')
                        ->schema([
                            Forms\Components\Radio::make('responsiveness')
                                ->label('SQD1: I spent an acceptable amount of time to complete my transaction')
                                ->helperText('Responsiveness')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('reliability')
                                ->label('SQD2: The office accurately informed and followed the transaction\'s requirements and steps')
                                ->helperText('Reliability')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('accessAndFacilities')
                                ->label('SQD3: My online transaction (including steps and payment) was simple and convenient')
                                ->helperText('Access and Facilities')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('communication')
                                ->label('SQD4: I easily found information about my transaction from the office or its website')
                                ->helperText('Communication')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('costs')
                                ->label('SQD5: I paid an acceptable amount of fees for my transaction')
                                ->helperText('Costs')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('integrity')
                                ->label('SQD6: I am confident my online transaction was secure')
                                ->helperText('Integrity')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('assurance')
                                ->label('SQD7: The office\'s online support was available, or (if asked questions) online support was quick to respond')
                                ->helperText('Assurance')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                                
                            Forms\Components\Radio::make('outcome')
                                ->label('SQD8: I got what I needed from the government office')
                                ->helperText('Outcome')
                                ->options([
                                    1 => 'Strongly Disagree',
                                    2 => 'Disagree',
                                    3 => 'Neutral',
                                    4 => 'Agree',
                                    5 => 'Strongly Agree',
                                    0 => 'N/A'
                                ])
                                ->required()
                                ->inline()
                                ->live(),
                        ]),
                        
                        Forms\Components\Textarea::make('remarks')
                            ->label('Remarks')
                            ->placeholder('Please provide any additional feedback or comments')
                            ->rows(3)
                            ->required(function (Forms\Get $get): bool {
                                // Check if any of the dimensions has a rating of 1 (Strongly Disagree)
                                $dimensions = [
                                    'responsiveness', 
                                    'reliability', 
                                    'accessAndFacilities', 
                                    'communication', 
                                    'costs', 
                                    'integrity', 
                                    'assurance', 
                                    'outcome'
                                ];
                                
                                foreach ($dimensions as $dimension) {
                                    if ((int) $get($dimension) === 1) {
                                        return true;
                                    }
                                }
                                
                                return false;
                            })
                            ->helperText(function (Forms\Get $get): string {
                                // Check if any of the dimensions has a rating of 1 (Strongly Disagree)
                                $dimensions = [
                                    'responsiveness', 
                                    'reliability', 
                                    'accessAndFacilities', 
                                    'communication', 
                                    'costs', 
                                    'integrity', 
                                    'assurance', 
                                    'outcome'
                                ];
                                
                                foreach ($dimensions as $dimension) {
                                    if ((int) $get($dimension) === 1) {
                                        return 'Remarks are required when providing a "Strongly Disagree" rating';
                                    }
                                }
                                return '';
                            }),
                ])
                ->action(function (array $data): void {
                    // Get the "Closed" status ID
                    $closedStatus = TicketStatus::where('name', 'Closed')->first();
                    
                    if ($closedStatus) {
                        // 1. Close the ticket
                        $this->record->update([
                            'ticket_status_id' => $closedStatus->id,
                            'resolved_at' => now(),
                        ]);
                        
                        // 2. Create and store the survey response
                        \App\Models\ClientSatisfactionSurvey::create([
                            'ticket_id' => $this->record->id,
                            'submitted_by_id' => Auth::id(),
                            'technician_id' => $this->record->assigned_to_id,
                            'is_auto_generated' => false,
                            'responsiveness' => $data['responsiveness'],
                            'reliability' => $data['reliability'],
                            'access_and_facilities' => $data['accessAndFacilities'],
                            'communication' => $data['communication'],
                            'costs' => $data['costs'],
                            'integrity' => $data['integrity'],
                            'assurance' => $data['assurance'],
                            'outcome' => $data['outcome'],
                            'remarks' => $data['remarks'] ?? null,
                        ]);
                        
                        // 3. Add a system comment indicating the ticket was closed by the user
                        $closingUserRole = Auth::id() === $this->record->created_by_id ? 'creator' : 
                            (Auth::id() === $this->record->requested_by_id ? 'requester' : 'user');
                        
                        $commentMessage = match ($closingUserRole) {
                            'creator' => 'Ticket was closed by the creator.',
                            'requester' => 'Ticket was closed by the requester.',
                            default => 'Ticket was closed by ' . Auth::user()->name . '.'
                        };
                        
                        $this->record->comments()->create([
                            'content' => $commentMessage,
                            'created_by_id' => Auth::id(),
                            'is_system_generated' => true,
                        ]);
                        
                        // 4. Send notifications to relevant parties
                        // Notify the assignee if there is one and they're not the one closing the ticket
                        if ($this->record->assigned_to_id && $this->record->assigned_to_id !== Auth::id()) {
                            Notification::make()
                                ->title('Ticket Closed')
                                ->body("Ticket #{$this->record->job_order_no} has been closed by " . 
                                    (Auth::id() === $this->record->created_by_id ? 'the creator' : 
                                    (Auth::id() === $this->record->requested_by_id ? 'the requester' : Auth::user()->name)) . ".")
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Ticket')
                                        ->url(route('filament.admin.resources.' . 
                                            ($this->record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                            '.view', ['record' => $this->record->id])),
                                ])
                                ->sendToDatabase($this->record->assignee);
                        }
                        
                        // Notify the creator if they're not the one closing the ticket and not the assignee
                        if ($this->record->created_by_id && 
                            $this->record->created_by_id !== Auth::id() && 
                            $this->record->created_by_id !== $this->record->assigned_to_id) {
                            
                            $creator = \App\Models\User::find($this->record->created_by_id);
                            
                            if ($creator) {
                                Notification::make()
                                    ->title('Your Ticket Has Been Closed')
                                    ->body("Ticket #{$this->record->job_order_no} has been closed by " . 
                                        (Auth::id() === $this->record->requested_by_id ? 'the requester' : Auth::user()->name) . ".")
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url(route('filament.admin.resources.' . 
                                                ($this->record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $this->record->id])),
                                    ])
                                    ->sendToDatabase($creator);
                            }
                        }
                        
                        // Notify the requester if they're not the one closing the ticket and not the creator or assignee
                        if ($this->record->requested_by_id && 
                            $this->record->requested_by_id !== Auth::id() && 
                            $this->record->requested_by_id !== $this->record->created_by_id &&
                            $this->record->requested_by_id !== $this->record->assigned_to_id) {
                            
                            $requester = \App\Models\User::find($this->record->requested_by_id);
                            
                            if ($requester) {
                                Notification::make()
                                    ->title('Requested Ticket Has Been Closed')
                                    ->body("Ticket #{$this->record->job_order_no} that you requested has been closed by " . 
                                        (Auth::id() === $this->record->created_by_id ? 'the creator' : Auth::user()->name) . ".")
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url(route('filament.admin.resources.' . 
                                                ($this->record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $this->record->id])),
                                    ])
                                    ->sendToDatabase($requester);
                            }
                        }

                        // Find all ticket admins
                        $ticketAdmins = \App\Models\User::whereHas('roles', function ($query) {
                            $query->where('name', 'ticket_admin');
                        })->get();

                        // Notify all ticket admins about the ticket closure
                        foreach ($ticketAdmins as $admin) {
                            // Skip if the admin is the one who closed the ticket
                            if ($admin->id === Auth::id()) {
                                continue;
                            }
                            
                            Notification::make()
                                ->title('Ticket Closed')
                                ->body("Ticket #{$this->record->job_order_no} has been closed by " . 
                                    (Auth::id() === $this->record->created_by_id ? 'the creator' : 
                                    (Auth::id() === $this->record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                    ". Satisfaction survey has been submitted.")
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Ticket')
                                        ->url(route('filament.admin.resources.' . 
                                            ($this->record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                            '.view', ['record' => $this->record->id])),
                                ])
                                ->sendToDatabase($admin);
                        }

                        // Make sure the assigned technician is notified if they weren't already
                        if ($this->record->assigned_to_id && 
                            $this->record->assigned_to_id !== Auth::id() && 
                            !$ticketAdmins->contains('id', $this->record->assigned_to_id)) {
                                
                            $technician = \App\Models\User::find($this->record->assigned_to_id);
                            
                            if ($technician) {
                                Notification::make()
                                    ->title('Ticket You Handled Has Been Closed')
                                    ->body("Ticket #{$this->record->job_order_no} that was assigned to you has been closed by " . 
                                        (Auth::id() === $this->record->created_by_id ? 'the creator' : 
                                        (Auth::id() === $this->record->requested_by_id ? 'the requester' : Auth::user()->name)) . 
                                        ". A satisfaction survey has been submitted for this ticket.")
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url(route('filament.admin.resources.' . 
                                                ($this->record->type->name === 'Incident' ? 'incidents' : 'service-requests') . 
                                                '.view', ['record' => $this->record->id])),
                                    ])
                                    ->sendToDatabase($technician);
                            }
                        }

                        // 5. Show success notification
                        Notification::make()
                            ->title('Ticket closed successfully')
                            ->success()
                            ->body('Thank you for your feedback!')
                            ->send();
                            
                        // 6. Redirect to the service requests list page
                        $this->redirect(ServiceRequestResource::getUrl('index'));
                    }
                })
                ->visible(fn (): bool =>
                    ((static::isPanelUser() && $this->record->created_by_id === Auth::id()) || 
                    (static::isPanelUser() && $this->record->requested_by_id === Auth::id())) && 
                    ($this->record->status->name ?? '') !== 'Closed'
                ),
        ];
    }
    
    protected static function isPanelUser(): bool
    {
        return auth()->user()->hasRole('panel_user');
    }
}