<?php

namespace App\Http\Controllers;

use App\Admin;
use App\MicroLesson;
use App\ModenaDisable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MicrolearningController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public function index(Request $request)
    {
        $model = ModenaDisable::first() ?? new ModenaDisable();
        $canAuthor = $this->canAuthor($request);
        $coursesEnabled = $model->elearning && ($request->user() instanceof Admin
            || Gate::any(['elearning-all-pages', 'enable-all']));
        if (!MicroLesson::trackingReady()) {
            $starterLessons = MicroLesson::isoStarterLessons();
            return view('user.elearning.learning-unavailable', compact('model', 'coursesEnabled', 'starterLessons'));
        }

        $filter = $request->validate([
            'q' => 'nullable|string|max:100',
            'view' => 'nullable|in:all,saved,completed',
        ]);
        $search = trim($filter['q'] ?? '');
        $tab = $filter['view'] ?? 'all';
        $account = $this->account($request);
        $catalog = MicroLesson::published()->leftJoin('micro_lesson_progress as progress', function ($join) use ($account) {
            $join->on('progress.lesson_id', '=', 'micro_lessons.id')
                ->where('progress.account_type', $account['account_type'])
                ->where('progress.account_id', $account['account_id']);
        });

        $counts = [
            'all' => (clone $catalog)->count(),
            'saved' => (clone $catalog)->where('progress.bookmarked', true)->count(),
            'completed' => (clone $catalog)->whereNotNull('progress.completed_at')->count(),
        ];

        if ($tab === 'saved') {
            $catalog->where('progress.bookmarked', true);
        } elseif ($tab === 'completed') {
            $catalog->whereNotNull('progress.completed_at');
        }
        if ($search !== '') {
            $catalog->where(function ($query) use ($search) {
                $query->where('micro_lessons.title', 'like', '%' . $search . '%')
                    ->orWhere('micro_lessons.topic', 'like', '%' . $search . '%');
            });
        }

        $lessons = $catalog->select('micro_lessons.id', 'title', 'topic', 'summary', 'minutes', 'progress.bookmarked', 'progress.completed_at')
            ->orderByDesc('published_at')->orderByDesc('micro_lessons.id')->paginate(12)->appends($filter);
        return view('user.elearning.learning', compact('model', 'canAuthor', 'coursesEnabled', 'lessons', 'counts', 'tab', 'search'));
    }

    public function preview(string $slug)
    {
        $lesson = MicroLesson::isoStarterLessons()[$slug] ?? null;
        abort_unless($lesson, 404);
        if (MicroLesson::trackingReady()) {
            $published = MicroLesson::published()->where('topic', $lesson['topic'])->orderBy('id')->firstOrFail();
            return redirect()->route('elearning.micro.show', $published->id);
        }
        $model = ModenaDisable::first() ?? new ModenaDisable();
        return view('user.elearning.lesson-preview', compact('lesson', 'model'));
    }

    public function show(Request $request, int $id)
    {
        $lesson = MicroLesson::published()->findOrFail($id);
        $progress = DB::table('micro_lesson_progress')->where($this->account($request, $id))->first();
        $model = ModenaDisable::first() ?? new ModenaDisable();
        return view('user.elearning.lesson', compact('lesson', 'progress', 'model'));
    }

    public function bookmark(Request $request, int $id)
    {
        $data = $request->validate(['saved' => 'required|boolean']);
        $this->updateProgress($request, $id, function ($lesson, $query) use ($data) {
            $query->update(['bookmarked' => $data['saved']]);
        });
        return back();
    }

    public function answer(Request $request, int $id)
    {
        $data = $request->validate(['choice' => 'required|integer|min:0|max:2']);
        $correct = $this->updateProgress($request, $id, function ($lesson, $query) use ($data) {
            $correct = (int) $data['choice'] === $lesson->answer;
            $query->increment('attempts');
            if ($correct) {
                $query->whereNull('completed_at')->update(['completed_at' => now()]);
            }
            return $correct;
        });

        return redirect()->route('elearning.micro.show', $id)->with('micro_result', ['lesson' => $id, 'correct' => $correct]);
    }

    private function updateProgress(Request $request, int $id, callable $update)
    {
        return DB::transaction(function () use ($request, $id, $update) {
            $lesson = MicroLesson::published()->sharedLock()->findOrFail($id);
            $account = $this->account($request, $id);
            DB::table('micro_lesson_progress')->insertOrIgnore($account);
            return $update($lesson, DB::table('micro_lesson_progress')->where($account));
        }, 3);
    }

    public function author(Request $request)
    {
        abort_unless($this->canAuthor($request), 403);
        $model = ModenaDisable::first() ?? new ModenaDisable();
        $lessons = MicroLesson::query()
            ->leftJoin('micro_lesson_progress as progress', 'progress.lesson_id', '=', 'micro_lessons.id')
            ->select('micro_lessons.id', 'title', 'topic', 'published_at', 'micro_lessons.updated_at')
            ->selectRaw('COUNT(progress.completed_at) as completions, COALESCE(SUM(progress.attempts), 0) as attempts')
            ->groupBy('micro_lessons.id', 'title', 'topic', 'published_at', 'micro_lessons.updated_at')
            ->orderByDesc('micro_lessons.updated_at')->orderByDesc('micro_lessons.id')->paginate(20);
        return view('user.elearning.micro-author', compact('model', 'lessons'));
    }

    public function edit(Request $request, ?int $id = null)
    {
        abort_unless($this->canAuthor($request), 403);
        $lesson = $id ? MicroLesson::findOrFail($id) : new MicroLesson();
        $model = ModenaDisable::first() ?? new ModenaDisable();
        return view('user.elearning.micro-form', compact('model', 'lesson'));
    }

    public function save(Request $request, ?int $id = null)
    {
        abort_unless($this->canAuthor($request), 403);
        $data = $request->validate([
            'title' => 'required|string|max:120',
            'topic' => 'required|string|max:60',
            'summary' => 'required|string|max:240',
            'body' => 'required|string|max:6000',
            'minutes' => 'required|integer|min:1|max:10',
            'question' => 'required|string|max:255',
            'choices' => 'required|array|size:3',
            'choices.0' => 'required|string|max:180',
            'choices.1' => 'required|string|max:180|different:choices.0',
            'choices.2' => 'required|string|max:180|different:choices.0,choices.1',
            'answer' => ['required', Rule::in([0, 1, 2])],
            'feedback' => 'required|string|max:255',
        ]);
        $data['choices'] = [$data['choices'][0], $data['choices'][1], $data['choices'][2]];
        $lesson = $id ? MicroLesson::findOrFail($id) : new MicroLesson();
        $lesson->fill($data)->save();
        return redirect()->route('elearning.micro.author')->with('micro_notice', 'Lesson saved.');
    }

    public function publish(Request $request, int $id)
    {
        abort_unless($this->canAuthor($request), 403);
        $data = $request->validate(['published' => 'required|boolean']);
        DB::transaction(function () use ($id, $data) {
            $lesson = MicroLesson::lockForUpdate()->findOrFail($id);
            $lesson->published_at = $data['published'] ? ($lesson->published_at ?? now()) : null;
            $lesson->save();
        }, 3);

        return redirect()->route('elearning.micro.author')->with('micro_notice', $data['published'] ? 'Lesson published.' : 'Lesson unpublished.');
    }

    private function canAuthor(Request $request): bool
    {
        return $request->user() instanceof Admin || Gate::allows('elearning-add-content');
    }

    private function account(Request $request, ?int $id = null): array
    {
        $user = $request->user();
        $account = ['account_type' => $user instanceof Admin ? 'admin' : 'user', 'account_id' => $user->getAuthIdentifier()];
        return $id === null ? $account : $account + ['lesson_id' => $id];
    }
}
