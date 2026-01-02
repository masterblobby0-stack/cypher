<?php

namespace App\Http\Controllers;

use App\Models\NoticeBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class NoticeBoardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Only super admin can manage all notices
        if ($user->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $query = NoticeBoard::query()->orderBy('is_pinned', 'desc')->orderBy('created_at', 'desc');

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhere('content', 'like', '%' . $request->search . '%');
            });
        }

        $notices = $query->paginate(15);
        $types = NoticeBoard::getTypes();
        $priorities = NoticeBoard::getPriorities();

        return view('notice-board.index', compact('notices', 'types', 'priorities'));
    }

    public function create()
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $types = NoticeBoard::getTypes();
        $priorities = NoticeBoard::getPriorities();

        return view('notice-board.create', compact('types', 'priorities'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:announcement,changelog,bug_report,resolved,maintenance,feature',
            'priority' => 'required|in:low,medium,high,critical',
            'status' => 'required|in:active,archived,draft',
            'version' => 'nullable|string|max:50',
            'is_pinned' => 'nullable|boolean',
            'is_dismissible' => 'nullable|boolean',
            'show_on_dashboard' => 'nullable|boolean',
            'superadmin_only' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['is_pinned'] = $request->boolean('is_pinned');
        $validated['is_dismissible'] = $request->boolean('is_dismissible', true);
        $validated['show_on_dashboard'] = $request->boolean('show_on_dashboard', true);
        $validated['superadmin_only'] = $request->boolean('superadmin_only');

        NoticeBoard::create($validated);

        ToastMagic::success('Notice created successfully.');
        return redirect()->route('notice-board.index');
    }

    public function edit(NoticeBoard $noticeBoard)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $types = NoticeBoard::getTypes();
        $priorities = NoticeBoard::getPriorities();

        return view('notice-board.edit', compact('noticeBoard', 'types', 'priorities'));
    }

    public function update(Request $request, NoticeBoard $noticeBoard)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:announcement,changelog,bug_report,resolved,maintenance,feature',
            'priority' => 'required|in:low,medium,high,critical',
            'status' => 'required|in:active,archived,draft',
            'version' => 'nullable|string|max:50',
            'is_pinned' => 'nullable|boolean',
            'is_dismissible' => 'nullable|boolean',
            'show_on_dashboard' => 'nullable|boolean',
            'superadmin_only' => 'nullable|boolean',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $validated['is_pinned'] = $request->boolean('is_pinned');
        $validated['is_dismissible'] = $request->boolean('is_dismissible', true);
        $validated['show_on_dashboard'] = $request->boolean('show_on_dashboard', true);
        $validated['superadmin_only'] = $request->boolean('superadmin_only');

        $noticeBoard->update($validated);

        ToastMagic::success('Notice updated successfully.');
        return redirect()->route('notice-board.index');
    }

    public function destroy(NoticeBoard $noticeBoard)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $noticeBoard->delete();

        ToastMagic::success('Notice deleted successfully.');
        return redirect()->route('notice-board.index');
    }

    public function dismiss(NoticeBoard $noticeBoard)
    {
        if (!$noticeBoard->is_dismissible) {
            return response()->json(['error' => 'This notice cannot be dismissed'], 403);
        }

        $noticeBoard->dismissFor(Auth::id());

        return response()->json(['success' => true]);
    }

    // Public changelog page
    public function changelog()
    {
        $changelogs = NoticeBoard::active()
            ->currentlyActive()
            ->forUser(Auth::user())
            ->whereIn('type', ['changelog', 'feature', 'resolved', 'bug_report'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $types = NoticeBoard::getTypes();

        return view('notice-board.changelog', compact('changelogs', 'types'));
    }

/**
 * Get notices for dashboard widget
 */
public function getDashboardNotices()
{
    $user = auth()->user();
    
    $query = NoticeBoard::where('status', 'active')
        ->where('show_on_dashboard', true)
        ->where(function ($q) {
            $q->whereNull('start_date')
                ->orWhere('start_date', '<=', now());
        })
        ->where(function ($q) {
            $q->whereNull('end_date')
                ->orWhere('end_date', '>=', now());
        });
    
    // Filter superadmin_only notices - check user type instead of method
    if (!$user || $user->type !== 'super admin') {
        $query->where('superadmin_only', false);
    }
    
    // Exclude dismissed notices for this user (only if relationship exists)
    if ($user && method_exists($user, 'dismissedNotices')) {
        $dismissedIds = $user->dismissedNotices()->pluck('notice_board_id')->toArray();
        if (!empty($dismissedIds)) {
            $query->whereNotIn('id', $dismissedIds);
        }
    }
    
    return $query->orderByDesc('is_pinned')
        ->orderByDesc('created_at')
        ->limit(5)
        ->get();
}

}