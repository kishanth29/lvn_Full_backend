<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TaskAssignment;
use App\Models\Notification;
use Carbon\Carbon;

class SendTaskReminders extends Command
{
    protected $signature = 'reminders:tasks';
    protected $description = 'Send reminders for pending/accepted tasks';

    public function handle()
    {
        // 🔎 Find all task assignments that are still pending/accepted
        $assignments = TaskAssignment::whereIn('status', ['assigned', 'in_progress'])
            ->get();

        foreach ($assignments as $assignment) {
            // Example: if task assigned more than 24 hours ago
            if (Carbon::parse($assignment->assigned_at)->diffInHours(now()) >= 24) {
                Notification::create([
                    'user_id' => $assignment->worker_id,
                    'message' => "Reminder: You still have a pending task (Task ID: {$assignment->task_id}). Please take action.",
                ]);

                $this->info("Reminder sent to worker {$assignment->worker_id} for task {$assignment->task_id}");
            }
        }

        return Command::SUCCESS;
    }
}
