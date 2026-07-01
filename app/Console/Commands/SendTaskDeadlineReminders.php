<?php

namespace App\Console\Commands;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification as NotificationFacade;

#[Signature('app:send-task-deadline-reminders')]
#[Description('Send a daily digest notification to each user about tasks due today or overdue')]
class SendTaskDeadlineReminders extends Command
{
    protected const REMINDER_TITLE = 'Task deadline reminder';

    public function handle(): int
    {
        User::query()->each(function (User $user): void {
            if ($this->alreadyNotifiedToday($user)) {
                return;
            }

            $tasks = Task::query()
                ->where('is_archived', false)
                ->where('status', '!=', TaskStatus::Done->value)
                ->where(function ($query) use ($user) {
                    $query->where('assigned_to', $user->id)
                        ->orWhere(function ($query) use ($user) {
                            $query->whereNull('assigned_to')->where('created_by', $user->id);
                        });
                })
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', today())
                ->get();

            if ($tasks->isEmpty()) {
                return;
            }

            $overdueCount = $tasks->filter(fn (Task $task) => $task->due_date->isPast() && ! $task->due_date->isToday())->count();
            $dueTodayCount = $tasks->count() - $overdueCount;

            $body = collect([
                $dueTodayCount > 0 ? "{$dueTodayCount} due today" : null,
                $overdueCount > 0 ? "{$overdueCount} overdue" : null,
            ])->filter()->implode(', ');

            $notification = Notification::make()
                ->title(self::REMINDER_TITLE)
                ->body("You have {$body}.")
                ->warning()
                ->actions([
                    Action::make('view')
                        ->label('View tasks')
                        ->url(TaskResource::getUrl('index'))
                        ->button(),
                ]);

            // Filament's DatabaseNotification implements ShouldQueue; sendNow() bypasses the
            // queue so the reminder is delivered even when no queue worker is running.
            NotificationFacade::sendNow($user, $notification->toDatabase());

            $this->info("Sent reminder to {$user->email}: {$body}");
        });

        return self::SUCCESS;
    }

    protected function alreadyNotifiedToday(User $user): bool
    {
        return $user->notifications()
            ->whereDate('created_at', today())
            ->get()
            ->contains(fn ($notification) => ($notification->data['title'] ?? null) === self::REMINDER_TITLE);
    }
}
