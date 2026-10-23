<?php
namespace App\Filament\Resources\IncidentResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use App\Models\User;

class CommentsRelationManager extends RelationManager
{
    protected static string $relationship = 'comments';
    
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\RichEditor::make('content')
                    ->required()
                    ->columnSpanFull(),
                    
                Forms\Components\Toggle::make('is_private')
                    ->label('Private comment (only visible to staff)')
                    ->default(false)
                    ->columnSpanFull(),
                    
                Forms\Components\Hidden::make('created_by_id')
                    ->default(fn () => Auth::id()),
                    
                Forms\Components\Hidden::make('is_system_generated')
                    ->default(false),
            ]);
    }
    
    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('content')
            ->columns([
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Author'),
                Tables\Columns\TextColumn::make('content')
                    ->html()
                    ->formatStateUsing(function ($record) {
                        if ($record->is_system_generated) {
                            return "<div class='text-gray-500 italic'>{$record->content}</div>";
                        }
                        return $record->content;
                    }),
                Tables\Columns\TextColumn::make('is_private')
                    ->label('Private')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('m/d/Y h:i A')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('system_comments')
                    ->label('System Comments')
                    ->query(fn ($query) => $query->where('is_system_generated', true))
                    ->toggle(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(function ($record, $data) {
                        // Get the parent ticket
                        $ticket = $this->getOwnerRecord();
                        
                        // Don't send notifications for system-generated comments
                        if ($data['is_system_generated'] ?? false) {
                            return;
                        }
                        
                        // Get the current user (comment creator)
                        $currentUser = Auth::user();
                        
                        // Generate the ticket URL once for reuse
                        $ticketUrl = route('filament.admin.resources.' .
                            ($ticket->type->name === 'Incident' ? 'incidents' : 'service-requests') .
                            '.view', ['record' => $ticket->id]);
                        
                        // 1. Notify the assigned technician if there is one and it's not the current user
                        if ($ticket->assigned_to_id && $ticket->assigned_to_id !== $currentUser->id) {
                            $assignee = User::find($ticket->assigned_to_id);
                            if ($assignee) {
                                // Send database notification
                                Notification::make()
                                    ->title('New Comment on Your Assigned Ticket')
                                    ->body("{$currentUser->name} commented on ticket #{$ticket->job_order_no}: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''))
                                    ->actions([
                                        \Filament\Notifications\Actions\Action::make('view')
                                            ->label('View Ticket')
                                            ->url($ticketUrl),
                                    ])
                                    ->sendToDatabase($assignee);
                                
                                // If comment creator is a panel user, send email notification as well
                                if ($currentUser->hasRole('panel_user')) {
                                    $assignee->notify(new \App\Notifications\TicketNotification(
                                        $ticket->id,
                                        $ticket->job_order_no,
                                        'New Comment on Your Assigned Ticket',
                                        "{$currentUser->name} commented on ticket #{$ticket->job_order_no}: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''),
                                        $ticketUrl
                                    ));
                                }
                            }
                        }
                        
                        // 2. Notify all ticket admins except the current user
                        // Get ticket category to determine which section admins to notify
                        $section = null;
                        if ($ticket->category) {
                            $categoryName = strtolower($ticket->category->name);
                            
                            // Determine section based on category
                            if (in_array($categoryName, ['hardware', 'software'])) {
                                $section = 'CSS';
                            } elseif (in_array($categoryName, ['network', 'email'])) {
                                $section = 'NS';
                            } elseif (in_array($categoryName, ['account', 'system'])) {
                                $section = 'IS';
                            } elseif ($categoryName === 'database') {
                                $section = 'DB';
                            }
                        }
                        
                        // Get admin users from the specific section
                        $adminQuery = User::whereHas('roles', function ($query) {
                            $query->whereIn('name', ['ticket_admin', 'super_admin']);
                        })->where('id', '!=', $currentUser->id);
                        
                        // If we have a specific section and comment is from a panel user, filter admins by section
                        if ($section && $currentUser->hasRole('panel_user')) {
                            $adminQuery->where(function($query) use ($section) {
                                // Include admins from the specified section
                                $query->where('section', $section)
                                    // Or include super_admins regardless of section
                                    ->orWhereHas('roles', function ($roleQuery) {
                                        $roleQuery->where('name', 'super_admin');
                                    });
                            });
                        }
                        
                        $ticketAdmins = $adminQuery->get();
                        
                        foreach ($ticketAdmins as $admin) {
                            // Send database notification
                            Notification::make()
                                ->title('New Comment on Ticket')
                                ->body("{$currentUser->name} commented on ticket #{$ticket->job_order_no}: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''))
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view')
                                        ->label('View Ticket')
                                        ->url($ticketUrl),
                                ])
                                ->sendToDatabase($admin);
                            
                            // If comment creator is a panel user, also send email notification
                            if ($currentUser->hasRole('panel_user')) {
                                $admin->notify(new \App\Notifications\TicketNotification(
                                    $ticket->id,
                                    $ticket->job_order_no,
                                    'New Comment on Ticket',
                                    "{$currentUser->name} commented on ticket #{$ticket->job_order_no}: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''),
                                    $ticketUrl
                                ));
                            }
                        }
                        
                        // 3. If the comment is not private, also notify the requester and creator if they're not the current user
                        if (!($data['is_private'] ?? false)) {
                            // Notify the requester if they exist and aren't the current user
                            if ($ticket->requested_by_id && $ticket->requested_by_id !== $currentUser->id) {
                                $requester = User::find($ticket->requested_by_id);
                                if ($requester && !$ticketAdmins->contains('id', $requester->id)) {
                                    // Send database notification
                                    Notification::make()
                                        ->title('New Comment on Your Requested Ticket')
                                        ->body("{$currentUser->name} commented on ticket #{$ticket->job_order_no} that you requested: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''))
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url($ticketUrl),
                                        ])
                                        ->sendToDatabase($requester);
                                        
                                    // If comment creator is a panel user, also send email notification
                                    if ($currentUser->hasRole('panel_user')) {
                                        $requester->notify(new \App\Notifications\TicketNotification(
                                            $ticket->id,
                                            $ticket->job_order_no,
                                            'New Comment on Your Requested Ticket',
                                            "{$currentUser->name} commented on ticket #{$ticket->job_order_no} that you requested: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''),
                                            $ticketUrl
                                        ));
                                    }
                                }
                            }
                            
                            // Notify the creator if they exist and aren't the current user or the requester
                            if ($ticket->created_by_id &&
                                $ticket->created_by_id !== $currentUser->id &&
                                $ticket->created_by_id !== $ticket->requested_by_id) {
                                $creator = User::find($ticket->created_by_id);
                                if ($creator && !$ticketAdmins->contains('id', $creator->id)) {
                                    // Send database notification
                                    Notification::make()
                                        ->title('New Comment on Your Ticket')
                                        ->body("{$currentUser->name} commented on ticket #{$ticket->job_order_no} that you created: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''))
                                        ->actions([
                                            \Filament\Notifications\Actions\Action::make('view')
                                                ->label('View Ticket')
                                                ->url($ticketUrl),
                                        ])
                                        ->sendToDatabase($creator);
                                        
                                    // If comment creator is a panel user, also send email notification
                                    if ($currentUser->hasRole('panel_user')) {
                                        $creator->notify(new \App\Notifications\TicketNotification(
                                            $ticket->id,
                                            $ticket->job_order_no,
                                            'New Comment on Your Ticket',
                                            "{$currentUser->name} commented on ticket #{$ticket->job_order_no} that you created: " . substr(strip_tags($data['content']), 0, 100) . (strlen(strip_tags($data['content'])) > 100 ? '...' : ''),
                                            $ticketUrl
                                        ));
                                    }
                                }
                            }
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->iconButton()
                    ->visible(fn ($record) => !$record->is_system_generated),
                Tables\Actions\DeleteAction::make()->iconButton()
                    ->visible(fn ($record) => !$record->is_system_generated),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function ($records) {
                            // Only delete non-system records
                            $records->filter(fn ($record) => !$record->is_system_generated)
                                ->each(fn ($record) => $record->delete());
                        }),
                ]),
            ]);
    }
}