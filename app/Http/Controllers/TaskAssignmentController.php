<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TaskAssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    // Admin assigns task to worker
    public function assignTask(Request $request, Task $task)
    {
        $user = Auth::user();

        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'worker_id' => 'required|exists:users,id',
        ]);

        // Prevent duplicate assignment
        $existing = TaskAssignment::where('task_id', $task->id)
            ->where('worker_id', $request->worker_id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Task already assigned to this worker'], 400);
        }

        $assignment = TaskAssignment::create([
            'task_id' => $task->id,
            'worker_id' => $request->worker_id,
            'status' => 'assigned',
        ]);

        $task->status = 'in_progress';
        $task->save();

        // 🔔 Create notification for worker
        \App\Models\Notification::create([
            'user_id' => $request->worker_id,
            'message' => "You have been assigned a new task: {$task->title}",
        ]);

        return response()->json([
            'message' => 'Task assigned successfully',
            'assignment' => $assignment
        ]);
    }


    // Worker responds to task (accept/reject)
    public function respondToTask(Request $request, Task $task)
    {
        $user = Auth::user();

        if ($user->role !== 'worker') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => 'required|in:accepted,rejected',
        ]);

        $assignment = TaskAssignment::where('task_id', $task->id)
            ->where('worker_id', $user->id)
            ->first();

        if (!$assignment) {
            return response()->json(['message' => 'No task assignment found for this worker'], 404);
        }

        $assignment->status = $request->status;
        $assignment->save();

        return response()->json(['message' => "Task {$request->status} successfully"]);
    }


    public function startTask(Request $request, Task $task)
    {
        $workerId = $request->user()->id;

        $assignment = TaskAssignment::where('task_id', $task->id)
            ->where('worker_id', $workerId)
            ->first();

        if (!$assignment) {
            return response()->json(['message' => 'No task assignment found for this worker'], 404);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $assignment->started_at = now();
        $assignment->latitude = $request->latitude;
        $assignment->longitude = $request->longitude;
        $assignment->status = 'in_progress'; // Optional status update
        $assignment->save();

        return response()->json([
            'message' => 'Task started successfully',
            'task_assignment' => $assignment
        ]);
    }

    public function updateLocation(Request $request, Task $task)
    {
        $workerId = $request->user()->id;

        $assignment = TaskAssignment::where('task_id', $task->id)
            ->where('worker_id', $workerId)
            ->first();

        if (!$assignment) {
            return response()->json(['message' => 'No task assignment found for this worker'], 404);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $assignment->latitude = $request->latitude;
        $assignment->longitude = $request->longitude;
        $assignment->save();

        return response()->json(['message' => 'Location updated successfully']);
    }



    public function completeTask(Request $request, Task $task)
    {
        $workerId = $request->user()->id;

        $assignment = TaskAssignment::where('task_id', $task->id)
            ->where('worker_id', $workerId)
            ->first();

        if (!$assignment) {
            return response()->json(['message' => 'No task assignment found for this worker'], 404);
        }

        $request->validate([
            'proof.*' => 'nullable|file|mimes:jpg,jpeg,png,mp4,mov,avi|max:10240',
            // max 10MB per file
        ]);

        $files = [];
        if ($request->hasFile('proof')) {
            foreach ($request->file('proof') as $file) {
                $path = $file->store('task_proofs', 'public');
                $files[] = $path;
            }
        }

        $assignment->completed_at = now();
        $assignment->status = 'completed';
        $assignment->proof_media = $files ? json_encode($files) : null;
        $assignment->save();

        return response()->json([
            'message' => 'Task completed successfully with proof',
            'task_assignment' => $assignment
        ]);
    }

    public function remainingTasks(Request $request)
    {
        $workerId = $request->user()->id;

        $tasks = TaskAssignment::with('task') // eager load task details
            ->where('worker_id', $workerId)
            ->whereIn('status', ['assigned', 'in_progress']) // not completed yet
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'remaining_tasks' => $tasks
        ]);
    }



}
