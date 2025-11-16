<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Task::query();

        // Search functionality
        if ($request->filled('search')) {
            $query->where(function ($query) use ($request) {
                $query->where('title', 'LIKE', '%' . $request->search . '%')
                    ->orWhere('description', 'LIKE', '%' . $request->search . '%');
            });
        }

        // Filter by status
        if ($request->filled('status') && in_array($request->status, [
            Task::NOT_STARTED,
            Task::IN_PROGRESS,
            Task::COMPLETED
        ])) {
            $query->where('status', $request->status);
        }

        // sort by due_date
        switch ($request->sort_option) {
            case 'due_date_asc':
                $query->orderBy('due_date', 'ASC');
                break;
            case 'due_date_desc':
                $query->orderBy('due_date', 'DESC');
                break;
            case 'created_ad_desc':
                $query->orderBy('created_at', 'DESC');
                break;
            case 'created_at_asc':
                $query->orderBy('created_at', 'ASC');
                break;
            default:
                $query->orderBy('id', 'DESC');
                break;
        }

        $tasks = $query->with('user')->paginate(10)->appends($request->all());

        return view('tasks.index', compact('tasks'));
    }

    /**
     * Display a listing of the soft-deleted resources.
     */
    public function trash(Request $request)
    {
        $query = Task::onlyTrashed();

        // Search functionality
        if ($request->filled('search')) {
            $query->where(function ($query) use ($request) {
                $query->where('title', 'LIKE', '%' . $request->search . '%')
                    ->orWhere('description', 'LIKE', '%' . $request->search . '%');
            });
        }

        // Filter by status
        if ($request->filled('status') && in_array($request->status, [
            Task::NOT_STARTED,
            Task::IN_PROGRESS,
            Task::COMPLETED
        ])) {
            $query->where('status', $request->status);
        }

        // sort by due_date
        switch ($request->sort_option) {
            case 'due_date_asc':
                $query->orderBy('due_date', 'ASC');
                break;
            case 'due_date_desc':
                $query->orderBy('due_date', 'DESC');
                break;
            case 'created_ad_desc':
                $query->orderBy('created_at', 'DESC');
                break;
            case 'created_at_asc':
                $query->orderBy('created_at', 'ASC');
                break;
            default:
                $query->orderBy('id', 'DESC');
                break;
        }

        $tasks = $query->onlyTrashed()->with('user')->paginate(10)->appends($request->all());

        return view('tasks.trash', compact('tasks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tasks.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request)
    {
        $data = array_merge(
            $request->all(),
            [
                'user_id' => Auth::id()
            ]
        );

        Task::create($data);

        return redirect()->route('tasks.index')->with('success', 'Công việc đã được tạo thành công.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $task = Task::findOrFail($id);

        return view('tasks.show', compact('task'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $task = Task::findOrFail($id);

        return view('tasks.edit', compact('task'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreTaskRequest $request, string $id)
    {
        $task = Task::findOrFail($id);

        $task->update($request->only('title', 'description', 'due_date', 'status'));

        return redirect()->route('tasks.index')->with('success', 'Công việc đã được cập nhật thành công.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Công việc đã được xóa thành công.');
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:0,1,2', // Assuming 0: Not Started, 1: In Progress, 2: Completed
        ]);

        $task = Task::findOrFail($id);
        $task->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Trạng thái công việc đã được cập nhật thành công.',
            'status' => $task->status,
        ]);
    }

    /**
     * Restore a soft-deleted resource.
     */
    public function restore($id)
    {
        $task = Task::withTrashed()->findOrFail($id);
        $task->restore();

        return redirect()->route('tasks.index')->with('success', 'Công việc đã được khôi phục thành công.');
    }
    /**
     * Permanently delete a soft-deleted resource.
     */
    public function forceDelete($id)
    {
        $task = Task::withTrashed()->findOrFail($id);
        $task->forceDelete();

        return redirect()->route('tasks.trash')->with('success', 'Công việc đã được xóa vĩnh viễn thành công.');
    }
    /**
     * Permanently delete all soft-deleted resources.
     */
    public function forceDeleteAll()
    {
        $tasks = Task::onlyTrashed()->get();
        foreach ($tasks as $task) {
            $task->forceDelete();
        }
        return redirect()->route('tasks.trash')->with('success', 'Tất cả công việc trong thùng rác đã được xóa vĩnh viễn thành công.');
    }
}
