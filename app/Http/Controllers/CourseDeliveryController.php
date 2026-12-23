<?php

namespace App\Http\Controllers;

use App\Course;
use App\CourseHeadingContent;
use App\Departments;
use App\ModenaDisable;
use App\Services\CourseDelivery;
use App\Services\H5pActivity;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CourseDeliveryController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
        $this->middleware('can:elearning-add-content')->only(['manage', 'assign', 'remove', 'saveActivity']);
    }

    public function index(Request $request, CourseDelivery $delivery)
    {
        $assigned = $request->user() instanceof User && $delivery->ready()
            ? $delivery->assigned($request->user()->id) : [];
        $model = ModenaDisable::first() ?? new ModenaDisable();
        return view('user.elearning.assigned', compact('assigned', 'model'));
    }

    public function due(Request $request, CourseDelivery $delivery)
    {
        $next = null;
        if ($request->user() instanceof User && $delivery->ready()) {
            foreach ($delivery->assigned($request->user()->id) as $assignment) {
                if ($assignment->due_at && $assignment->due_at->isPast()) {
                    $next = [
                        'key' => $assignment->id . '-' . $assignment->next->id . '-' . $assignment->due_at->timestamp,
                        'lesson' => $assignment->next->name,
                        'url' => route('elearning.rich_text', $assignment->next->id),
                    ];
                    break;
                }
            }
        }
        return response()->json($next)->header('Cache-Control', 'private, no-store');
    }

    public function snooze(Request $request, int $id, CourseDelivery $delivery)
    {
        abort_unless($request->user() instanceof User && $delivery->ready(), 404);
        DB::table('course_delivery_assignments')->where('id', $id)->where('user_id', $request->user()->id)
            ->update(['snoozed_until' => CarbonImmutable::now('UTC')->addHour(), 'updated_at' => now()]);
        return redirect()->route('elearning.micro.assigned');
    }

    public function manage(int $id, CourseDelivery $delivery)
    {
        abort_unless($delivery->ready(), 503, 'Apply the course delivery migration first.');
        $course = Course::where('is_deleted', false)->findOrFail($id);
        $model = ModenaDisable::first() ?? new ModenaDisable();
        $users = User::where('approved', true)->orderBy('name')->get(['id', 'name', 'email']);
        $departments = Departments::orderBy('departmentname')->get(['id', 'departmentname']);
        $assignments = DB::table('course_delivery_assignments as delivery')->join('users', 'users.id', '=', 'delivery.user_id')
            ->where('delivery.course_id', $id)->whereNull('users.deleted_at')->orderBy('users.name')
            ->select('delivery.*', 'users.name')->paginate(25);
        $topics = $delivery->lessons($id)->pluck('course_heading_contents.id');
        $completionCounts = DB::table('course_heading_content_users')
            ->whereIn('user_id', $assignments->pluck('user_id'))
            ->whereIn('course_heading_content_id', $topics)->groupBy('user_id')
            ->selectRaw('user_id, COUNT(DISTINCT course_heading_content_id) as completed')->pluck('completed', 'user_id');
        $topicCount = $topics->count();
        return view('user.elearning.delivery-manage', compact('course', 'model', 'users', 'departments', 'assignments', 'completionCounts', 'topicCount'));
    }

    public function assign(Request $request, int $id, CourseDelivery $delivery)
    {
        abort_unless($delivery->ready(), 503);
        Course::where('is_deleted', false)->where('published', true)->findOrFail($id);
        abort_unless($delivery->lessons($id)->exists(), 422, 'Add a lesson before scheduling delivery.');
        $data = $request->validate([
            'users' => 'required_without:department|nullable|array',
            'users.*' => 'integer|distinct|exists:users,id',
            'department' => 'required_without:users|nullable|integer|exists:departments,id',
            'starts' => 'required|date_format:Y-m-d\TH:i',
            'interval' => 'required|integer|min:1|max:168',
        ]);
        $department = isset($data['department']) ? Departments::findOrFail($data['department'])->departmentname : null;
        $users = User::where('approved', true)->where(function ($query) use ($data, $department) {
            $query->whereIn('id', $data['users'] ?? []);
            if ($department !== null) {
                $query->orWhere('deptid', $department);
            }
        })->pluck('id');
        if ($users->isEmpty()) {
            return back()->withErrors(['users' => 'Choose at least one approved user.']);
        }

        $starts = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['starts'], 'Asia/Riyadh')->utc();
        $now = now();
        foreach ($users->chunk(150) as $batch) {
            $rows = $batch->map(function ($userId) use ($id, $data, $starts, $now) {
                return ['user_id' => $userId, 'course_id' => $id, 'interval_hours' => $data['interval'],
                    'starts_at' => $starts, 'created_at' => $now, 'updated_at' => $now];
            })->all();
            DB::table('course_delivery_assignments')->insertOrIgnore($rows);
        }
        return redirect()->route('elearning.delivery.manage', $id)->with('micro_notice', 'New assignments saved. Existing schedules were kept.');
    }

    public function saveActivity(Request $request, int $id, H5pActivity $activity)
    {
        abort_unless(Schema::hasColumn('course_heading_contents', 'h5p_url'), 503);
        $lesson = CourseHeadingContent::where('is_deleted', false)->whereHas('courseHeading.course', function ($query) {
            $query->where('courses.is_deleted', false);
        })->findOrFail($id);
        $data = $request->validate(['h5p_url' => 'nullable|string|max:500']);
        $url = $data['h5p_url'] ?? null;
        if ($url && !$activity->embedUrl($url, $request->getHost())) {
            return back()->withErrors(['h5p_url' => 'Enter an HTTPS embed URL from a configured external H5P host.'])->withInput();
        }
        $lesson->h5p_url = $url;
        $lesson->save();

        return redirect()->route('elearning.rich_text', $id)->with('micro_notice', 'H5P activity updated.');
    }

    public function remove(int $id, int $assignment, CourseDelivery $delivery)
    {
        abort_unless($delivery->ready(), 503);
        DB::table('course_delivery_assignments')->where('course_id', $id)->where('id', $assignment)->delete();
        return redirect()->route('elearning.delivery.manage', $id)->with('micro_notice', 'Assignment removed. Course progress is kept.');
    }
}
