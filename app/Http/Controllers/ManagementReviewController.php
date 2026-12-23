<?php

namespace App\Http\Controllers;

use App\Categories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Lang;


use Auth;
use DB;
use Session;
use Carbon\Carbon;
use App\User;
use App\Departments;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;
use App\Http\Requests\ManagementReview\AddManagementReviewRequest;
use App\Http\Requests\ManagementReview\AddCorrectiveRequest;
use App\ManagementAgendaType;
use App\ManagementAgendaPoint;
use App\Mail\ManagementReviewAdd;
use App\Mail\ManagementReviewMeetingCancelled;
use App\Mail\CorrectiveAddIssue;
use App\Mail\CorrectiveResponseNotification;
use App\Mail\CorrectiveIssueAwaitingApproval;
use App\Mail\ManagementReviewMeetingChangeSchedule;
use App\ManagementAgendaPointList;
use App\ManagementReviewScheduleNote;
use App\ManagementLocation;
use App\ManagementReviewSchedule;
use App\ManagementReviewDecision;
use App\ManagementAgendaReview;
use App\ManagementDirectReview;
use App\ManagementReviewIsoConclusion;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\ManagementReviewScheduleAgendaType;
use App\ManagementReviewScheduleParticipant;
use App\ManagementReviewScheduleManagementParticipant;
use App\Type;
use App\Issuereviewer;
use App\ManagementReviewScheduleCorrective;
use PhpOffice\PhpSpreadsheet\Calculation\Category;
use App\Corrective;
use App\Services\ManagementReviewBrief;
use App\Services\RequestPermissions;

class ManagementReviewController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */

    private function reviewModel()
    {
        $model = DB::table('modenadisable')->first();
        $permissions = app(RequestPermissions::class);
        abort_unless($model && $model->managementreview && (
            Auth::guard('admin')->check() || $permissions->allows(Auth::user(), 'management-all-pages')
            || $permissions->allows(Auth::user(), 'enable-all')
        ), 403);

        return $model;
    }

    public function champions(Request $request, \App\Services\ChampionEvidence $evidence, \App\Services\QuarterlyChampionAwards $awards)
    {
        $model = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);

        $awardPeriod = $request->validate(['award_period' => 'nullable|regex:/^[0-9]{4}-Q[1-4]$/'])['award_period'] ?? $awards->period();
        $awardPeriods = $awards->selectablePeriods($awardPeriod);
        $awardTitles = $awards::TITLES;
        $awardsReady = $awards->ready();
        $awardSources = $awardsReady ? $awards->sources($model, $request->user()) : [];
        $quarterlyRows = $awardsReady ? $awards->grantedAwards($awardPeriod)
            ->filter(function ($award) use ($awardTitles) {
                return isset($awardTitles[$award->category]);
            })->map(function ($award) {
                return ['award' => $award];
            }) : collect();
        $shownCategories = $quarterlyRows->map(function ($row) {
            return $row['award']->category;
        })->all();
        $missingAwards = collect(array_diff_key($awardTitles, array_flip($shownCategories)))->map(function ($title) {
            return ['unawarded_title' => $title];
        });
        $rows = $quarterlyRows->concat($missingAwards)->sortBy(function ($row) use ($awardTitles) {
            $title = isset($row['award']) ? $awardTitles[$row['award']->category] : $row['unawarded_title'];
            return array_search($title, array_values($awardTitles), true);
        })->values();
        $evidenceModules = $evidence->modules($model, $request->user());
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $candidates = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, 20)->values(), $rows->count(), 20, $page,
            ['path' => $request->url(), 'query' => ['award_period' => $awardPeriod]]
        );
        return response()->view('user.managementreview.champion-register', compact(
            'model', 'candidates', 'evidenceModules',
            'awardPeriod', 'awardPeriods', 'awardSources', 'awardTitles', 'awardsReady'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function quarterlyAwardsAutomatic(Request $request)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $period = $request->validate(['period' => 'nullable|regex:/^[0-9]{4}-Q[1-4]$/'])['period'] ?? null;

        return redirect()->route('management.champions', $period ? ['award_period' => $period] : [])
            ->with('msg', 'cgbod now awards quarterly Champion badges automatically from verified work.');
    }

    public function brief(Request $request, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        $request->validate(['year' => 'nullable|integer|min:1901|max:2155', 'decision' => 'nullable|string|max:64']);
        $currentYear = now('Asia/Riyadh')->year;
        $year = (int) ($request->input('year') ?? $currentYear);
        $reviewInputs = app(\App\Services\ManagementReviewInputs::class)->collect($model, $request->user());
        $directReviewsAvailable = Schema::hasTable('management_direct_reviews');
        $evidenceReady = $directReviewsAvailable && Schema::hasColumn('management_direct_reviews', 'input_evidence');
        $directReviews = collect();
        if ($directReviewsAvailable && $reviewInputs) {
            $latestPerSource = DB::table('management_direct_reviews')->selectRaw('MAX(id)')->groupBy('source');
            $latestIds = (clone $latestPerSource)->whereNotNull('reviewed_at')
                ->union((clone $latestPerSource)->whereNotNull('review_comment'))
                ->union((clone $latestPerSource)->whereNotNull('action'))
                ->union((clone $latestPerSource)->whereNotNull('action')->whereNull('completed_at'));
            if ($evidenceReady) {
                $latestIds->union((clone $latestPerSource)->whereNotNull('escalated'));
            }
            $directReviews = ManagementDirectReview::with('owner')->whereIn('source', array_column($reviewInputs, 'source'))
                ->whereIn('id', $latestIds)->latest('id')->get()->groupBy('source');
        }
        $canReviewDirectly = $directReviewsAvailable && $this->canReviewDirectly();
        [$decisionsNeeded, $assignedFollowUp] = $brief->decisionQueues(
            $reviewInputs, $directReviews, $evidenceReady, $canReviewDirectly, (int) $request->user()->getAuthIdentifier()
        );
        if ($request->boolean('decisions_only')) {
            return response()->view('user.managementreview.decision-list', compact('decisionsNeeded', 'year', 'canReviewDirectly'))
                ->header('Cache-Control', 'private, no-store');
        }

        $selectedDecision = null;
        if ($canReviewDirectly && $request->filled('decision')) {
            $selectedDecision = collect($reviewInputs)->firstWhere('source', $request->input('decision'));
        }
        $years = $this->reviewYears($currentYear)->push($year)->unique()->sortDesc();
        $meetings = ManagementReviewSchedule::query()
            ->where('date', '>=', $year.'-01-01')->where('date', '<', ($year + 1).'-01-01');
        $scheduledMeetings = (clone $meetings)->where('status', 'Scheduled')
            ->with('managementLocation')->orderBy('date')->orderBy('time')->orderBy('id')->get();
        $scheduledMeeting = $scheduledMeetings->first();
        $completedMeeting = (clone $meetings)->where('status', 'Completed')
            ->latest('date')->latest('id')->first();
        $actions = $brief->actions($meetings->select('id')->where('status', '!=', 'Cancelled'), 12, $year.'-01-01');

        $performanceInsights = app(\App\Services\ManagementReviewPerformance::class)->insights($reviewInputs, $actions, $year);
        $directReviewOwners = $canReviewDirectly ? $this->agendaReviewerQuery()->orderBy('name')->get(['id', 'name']) : collect();

        $decisionsAvailable = $brief->decisionsAvailable();
        $agendaByMeeting = $decisionsAvailable && $scheduledMeetings->isNotEmpty()
            ? ManagementReviewDecision::whereIn('schedule_id', $scheduledMeetings->modelKeys())->get(['id', 'schedule_id', 'source'])
                ->groupBy('schedule_id') : collect();

        $addedAgendaItems = $scheduledMeeting ? $agendaByMeeting->get($scheduledMeeting->id, collect()) : collect();

        return view('user.managementreview.review-brief', compact(
            'model', 'year', 'years', 'scheduledMeetings', 'scheduledMeeting', 'completedMeeting', 'actions', 'reviewInputs', 'decisionsAvailable', 'agendaByMeeting', 'addedAgendaItems',
            'canReviewDirectly', 'directReviewsAvailable', 'directReviewOwners', 'directReviews', 'performanceInsights', 'evidenceReady', 'decisionsNeeded', 'assignedFollowUp', 'selectedDecision'
        ));
    }

     public function meetings(Request $request)
     {
        $models = $this->reviewModel();
        app(\App\Services\PageLoadCounter::class)->record('managementreview');
        //end of superadmin codes


        $filters = $request->validate([
            'year' => 'nullable|integer|min:1901|max:2155',
            'status' => 'nullable|in:Scheduled,Completed,Cancelled',
            'archive' => 'nullable|in:active,archived',
        ]);
        $query = ManagementReviewSchedule::with('managementLocation');
        if (!empty($filters['year'])) {
            $query->whereYear('date', $filters['year']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $archiveReady = Schema::hasColumn('management_review_schedules', 'archived_at');
        if ($archiveReady && ($filters['archive'] ?? null) === 'archived') {
            $query->whereNotNull('archived_at');
        } elseif ($archiveReady && ($filters['archive'] ?? null) === 'active') {
            $query->whereNull('archived_at');
        }
        $datas = $query->latest('date')->latest('id')->get();
        $attendees = DB::table('management_review_schedules_management_participants as participants')
            ->leftJoin('users', 'users.id', '=', 'participants.manage_participant_id')
            ->whereIn('participants.schedule_id', $datas->modelKeys())
            ->get(['participants.schedule_id', 'users.name'])->groupBy('schedule_id');
        $years = $this->reviewYears(today('Asia/Riyadh')->year)->implode(',');

        return view('user.managementreview.meetings')
                                       ->with('datas', $datas)
                                       ->with('archiveReady', $archiveReady)
                                       ->with('attendees', $attendees)
                                       ->with('filters', $filters)
                                       ->with('years',$years)
                                       ->with('model', $models);
     }


/**--Add management review schedule--*/

     public function addmanagementreview(Request $request, ManagementReviewBrief $brief)
     {
        $models = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $source = $request->validate(['review_source' => 'nullable|string|max:64'])['review_source'] ?? null;
        $reviewInput = $source ? $this->reviewAgendaSource($models, $request, $source, $brief) : null;
        $users = User::where('approved',1)->get();
        $types = ManagementAgendaType::all();
        $points = ManagementAgendaPoint::all();
        $locations = ManagementLocation::all();
        return view('user.managementreview.addmanagementreview')
                                       ->with('reviewInput', $reviewInput)
                                       ->with('users',$users)
                                       ->with('types',$types)
                                       ->with('points',$points)
                                       ->with('locations',$locations)
                                       ->with('model', $models);
     }


    public function selectagenda(Request $request)
    {
        $this->reviewModel();
        $data = $request->validate([
            'type_value' => 'required|array|min:1',
            'type_value.*' => 'required|string|distinct|exists:management_agenda_types,name',
        ]);
        $template = ManagementAgendaPoint::where('agenda_type', implode(',', $data['type_value']))->first();
        $agenda_id = $template ? $template->id : null;
        $points = preg_split('/\R/', (string) ($template->points ?? ''), -1, PREG_SPLIT_NO_EMPTY);
        $data = '<ul>';
        foreach ($points as $point) {
            $data .= '<li>'.e($point).'</li>';
        }
        $data .= '</ul>';

        return response()->json([
            'status'=>200,
            'data'=>$data,
            'agenda_id'=>$agenda_id,
        ]);
    }

    public function selectmodifyagendadata(Request $request)
    {
        $this->reviewModel();
        $request->validate(['datasid' => 'required|integer|exists:management_agenda_points,id']);
        $id = $request->input('datasid');
        $detail_type = ManagementAgendaPoint::where('id',$id)->value('detail_type');
        $points=  ManagementAgendaPointList::where('agenda_point_detail_type',$detail_type)->get();
        return response()->json([
            'status'=>200,
            'data'=>$points,
            'main_point_id'=>$id,
            'detail_type'=>$detail_type
        ]);
    }

    public function updateagendaajax(Request $request)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $data = $request->validate([
            'agenda_points_id' => 'required|integer',
            'detail_type' => 'required|string',
            'points' => 'required|array|min:1',
            'points.*' => 'required|string',
            'agendaid' => 'required|array|size:'.count((array) $request->input('points')),
            'agendaid.*' => 'required|integer|distinct',
        ]);
        DB::transaction(function () use ($data) {
            $template = ManagementAgendaPoint::lockForUpdate()->findOrFail($data['agenda_points_id']);
            abort_unless((string) $template->detail_type === $data['detail_type'], 422);
            $items = ManagementAgendaPointList::where('agenda_point_detail_type', $template->detail_type)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless($items->count() === count($data['agendaid'])
                && !$items->keys()->diff($data['agendaid'])->count(), 422);
            foreach (array_combine($data['agendaid'], $data['points']) as $id => $point) {
                $items[$id]->update(['points' => $point]);
            }
            $template->points = $items->pluck('points')->implode("\n");
            $template->updated_by = Auth::user()->email;
            $template->save();
        });

        return response()->json([
            'status'=>200,
            'data'=>null,
        ]);
    }

    public function insertmanagementreview(AddManagementReviewRequest $request, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $source = $request->input('review_source');
        $reviewInput = $source ? $this->reviewAgendaSource($model, $request, $source, $brief) : null;
        $types = $request->input('agenda_type');
        $template = ManagementAgendaPoint::whereKey($request->input('agenda'))
            ->where('agenda_type', implode(',', $types))->first();
        if (!$template) {
            return back()->withErrors(['agenda' => 'The selected agenda no longer matches these agenda types.'])->withInput();
        }
        $typeIdsByName = ManagementAgendaType::whereIn('name', $types)
            ->selectRaw('name, MIN(id) as id')->groupBy('name')->pluck('id', 'name');
        $typeids = array_map(function ($name) use ($typeIdsByName) {
            return $typeIdsByName[$name];
        }, $types);
        $otherAttendee = in_array('other', $request->management_participants, true);

        $agenda_type = implode(',',$typeids);
        $participants = implode(',',$request->participants);
        $management_part = implode(',',$request->management_participants);

        $admins = DB::table('admins')->where('email',Auth::user()->email)->first();
        if($admins)
        {
            $addedby_id = DB::table('users')->where('email',Auth::user()->email)->value('id');
        }
        else
        {
            $addedby_id = Auth::user()->id;
        }

        $data = array(
                        'date'=>$request->date,
                        'time'=>$request->time,
                        'location'=>$request->location,
                        'agenda_type'=>$agenda_type,
                        'agenda_points'=>$request->agenda,
                        'agenda_point_detail_type'=>$template->detail_type,
                        'participants'=>$participants,
                        'management_participants'=>$management_part,
                        'management_participants_other' => $otherAttendee ? $request->management_participants_oth : null,
                        'management_participants_other_email' => $otherAttendee ? $request->management_participants_oth_email : null,
                        'added_by'=>$addedby_id,
                        'status'=>'Scheduled',
                     );
        if (Schema::hasColumn('management_review_schedules', 'agenda_snapshot')) {
            $data['agenda_snapshot'] = ManagementAgendaPointList::where('agenda_point_detail_type', $template->detail_type)
                ->orderBy('id')->get(['id', 'points'])->toArray();
        }
        DB::transaction(function () use ($data, $typeids, $request, $reviewInput) {
            $meetingId = ManagementReviewSchedule::create($data)->getKey();
            if ($reviewInput) {
                ManagementReviewDecision::create([
                    'schedule_id' => $meetingId,
                    'source' => $reviewInput['source'],
                    'title' => $reviewInput['name'].' · '.$reviewInput['label'],
                ]);
            }
            foreach ($typeids as $typeId) {
                ManagementReviewScheduleAgendaType::create(['schedule_id' => $meetingId, 'agenda_type_id' => $typeId]);
            }
            foreach ($request->participants as $participant) {
                ManagementReviewScheduleParticipant::create(['schedule_id' => $meetingId, 'participants_id' => $participant]);
            }
            foreach ($request->management_participants as $participant) {
                ManagementReviewScheduleManagementParticipant::create(['schedule_id' => $meetingId, 'manage_participant_id' => $participant]);
            }
        });

        $notification = EmailNotification::where('module', 'managementreview')
            ->where('item', 'Add Management Review')->where('is_blocked', false)->first();
        if ($notification) {
            $recipientIds = collect($request->participants)->merge($request->management_participants)
                ->reject(function ($id) { return $id === 'other'; })
                ->merge(EmailNotificationsUserDetails::where('notification_id', $notification->id)->pluck('user_id'))
                ->unique();
            $recipients = User::whereIn('id', $recipientIds)->get(['name', 'email']);
            if ($otherAttendee) {
                $recipients->push((object) [
                    'name' => $request->management_participants_oth,
                    'email' => $request->management_participants_oth_email,
                ]);
            }
            foreach ($recipients->unique(function ($recipient) { return strtolower((string) $recipient->email); }) as $recipient) {
                \App\Services\ModuleMailer::sendAfterSave($recipient->email, new ManagementReviewAdd([
                    'name' => $recipient->name,
                    'date' => date('d/m/Y', strtotime($request->date)),
                    'email_content' => $notification->email_content,
                    'item' => $notification->item,
                    'time' => $request->time,
                ]), 'managementreview');
            }
        }

        if ($reviewInput) {
            return redirect()->route('management.brief', ['year' => substr($request->date, 0, 4)], 303)
                ->with('management_review_message', $notification
                    ? 'Meeting scheduled and item added to its agenda.'
                    : 'Meeting scheduled and item added to its agenda. Email invitations are disabled.');
        }

        return redirect()->route('management.meetings')->with('message', $notification
            ? 'Management review scheduled.' : 'Management review scheduled. Email invitations are disabled.');
    }

 /**--Cancel Meeting--*/

    public function cancelmeetingreason(Request $request)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $fields = $request->validate(['review_id_value' => 'required|integer', 'cancel_reason_value' => 'required|string|max:2000']);
        $id = $fields['review_id_value'];
        $cancel_reason_value = $fields['cancel_reason_value'];
        $this->updateScheduledMeeting($id, ['status' => 'Cancelled', 'meeting_cancel_reason' => $cancel_reason_value]);
        $s_datas = ManagementReviewSchedule::where('id',$id)->first();
        $participants = ManagementReviewScheduleParticipant::where('schedule_id',$id)->pluck('participants_id')->toArray();
        $management_participants = ManagementReviewScheduleManagementParticipant::where('schedule_id',$id)->pluck('manage_participant_id')->toArray();

        //sending mail for participants and management participants
        $emails = EmailNotification::where('module','managementreview')
                                                            ->where('item','Management Review Meeting Cancelled')
                                                            ->where('is_blocked',false)
                                                            ->first();

            if($emails)
            {
                foreach($participants as $participant)
                {
                    $name = User::where('id',$participant)->value('name');
                    $email = User::where('id',$participant)->value('email');
                    $emaildata = array(
                                        'name' => $name,
                                        'email_content'=>$emails->email_content,
                                        'item'=>$emails->item,
                                        'date' => date("d/m/Y", strtotime($s_datas->date)),
                                        'time'=>$s_datas->time,
                                        'reason'=>$request->input('cancel_reason_value'),
                                        );
                    \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingCancelled($emaildata), 'managementreview');
                }

                if($s_datas->management_participants_other_email==NULL)
                {
                    foreach($management_participants as $mparticipant)
                    {
                        $name = User::where('id',$mparticipant)->value('name');
                        $email = User::where('id',$mparticipant)->value('email');
                        $emaildata = array(
                                            'name' => $name,
                                            'email_content'=>$emails->email_content,
                                            'item'=>$emails->item,
                                            'date' => date("d/m/Y", strtotime($s_datas->date)),
                                            'time'=>$s_datas->time,
                                            'reason'=>$request->input('cancel_reason_value'),
                                            );
                        \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingCancelled($emaildata), 'managementreview');
                    }
                }
              else
              {
                  $email = $s_datas->management_participants_other_email;
                  $emaildata = array(
                                    'name' => $s_datas->management_participants_other,
                                    'email_content'=>$emails->email_content,
                                    'item'=>$emails->item,
                                    'date' => date("d/m/Y", strtotime($s_datas->date)),
                                    'time'=>$s_datas->time,
                                    'reason'=>$request->input('cancel_reason_value'),
                                  );
                  \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingCancelled($emaildata), 'managementreview');
              }


                $userdatas = EmailNotificationsUserDetails::where('notification_id',$emails->id)->get();
                if(count($userdatas) > 0)
                {
                    $adminaddedusers = array();
                    foreach($userdatas as $userdata)
                    {
                      array_push($adminaddedusers,$userdata->user_id);
                    }

                    foreach($adminaddedusers as $adminaddeduser)
                    {
                        $name = User::where('id',$adminaddeduser)->value('name');
                        $email = User::where('id',$adminaddeduser)->value('email');
                        $emaildata = array(
                                            'name' => $name,
                                            'email_content'=>$emails->email_content,
                                            'item'=>$emails->item,
                                            'date' => date("d/m/Y", strtotime($s_datas->date)),
                                            'time'=>$s_datas->time,
                                            'reason'=>$request->input('cancel_reason_value'),
                                          );
                        \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingCancelled($emaildata), 'managementreview');
                    }
                }

            }
            else
            {
               return response()->json([
                           'status'=>503,
                           'data'=>null,
                        ]);
            }

        return response()->json([
            'status'=>200,
            'data'=>null,
        ]);
    }


    /**--Record Minutes--*/

    public function recordminutes($id, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        $data = ManagementReviewSchedule::findOrFail($id);
        $agendapoints = $brief->agendaTopics($data);
        $notes = ManagementReviewScheduleNote::where('schedule_id', $id)->get();
        $decisions = $brief->decisions($data);

        $decisionSourceLinks = $decisions->isEmpty() && empty($data->brief_snapshot['review_inputs']) ? [] : collect(
            app(\App\Services\ManagementReviewInputs::class)->collect($model, Auth::user(), false)
        )->pluck('url', 'source')->all();
        $agendaTypeNames = ManagementAgendaType::whereIn('id', explode(',', (string) $data->agenda_type))
            ->orderBy('id')->pluck('name')->unique()->implode(', ');

        $agendaReviewsAvailable = Schema::hasTable('management_agenda_reviews');
        $agendaReviews = $agendaReviewsAvailable
            ? ManagementAgendaReview::where('schedule_id', $id)->with('reviewer')->get()->groupBy(function ($review) {
                return $review->topic_kind.':'.$review->topic_id;
            }) : collect();
        $eligibleReviewers = $agendaReviewsAvailable && $data->status === 'Scheduled'
            ? $this->agendaReviewerQuery()->orderBy('name')->get(['id', 'name']) : collect();

        $isoReady = Schema::hasTable('management_review_iso_conclusions');
        $isoStandards = $this->applicableIsoStandards($agendaTypeNames);
        $isoConclusions = $isoReady ? ManagementReviewIsoConclusion::where('schedule_id', $id)->get()->keyBy('standard') : collect();
        $canManageConclusions = $this->canReviewDirectly();
        $effectivenessReady = Schema::hasColumn('management_review_decisions', 'effectiveness_due');
        $decisionOwners = $data->status === 'Scheduled' && ($decisions->isNotEmpty() || ($effectivenessReady && $isoStandards && $canManageConclusions))
            ? User::where('approved', 1)->orderBy('name')->get(['id', 'name']) : collect();

        $dispositionReady = Schema::hasColumn('management_review_decisions', 'disposition');
        $effectivenessOwners = $effectivenessReady && $canManageConclusions && $decisions->isNotEmpty() && Schema::hasTable('management_direct_reviews')
            ? $this->agendaReviewerQuery()->orderBy('name')->get(['id', 'name']) : collect();
        $agendaResponseReady = $agendaReviewsAvailable && Schema::hasColumn('management_agenda_reviews', 'response_due');
        $closeoutGaps = $data->status === 'Scheduled' && $canManageConclusions ? $brief->closeoutGaps($data, $isoStandards) : [];

        return view('user.managementreview.recordminutes', compact('data', 'agendapoints', 'notes', 'model', 'decisions', 'decisionOwners', 'decisionSourceLinks', 'agendaTypeNames', 'agendaReviewsAvailable', 'agendaReviews', 'eligibleReviewers', 'isoReady', 'isoStandards', 'isoConclusions', 'canManageConclusions', 'effectivenessReady', 'closeoutGaps', 'agendaResponseReady', 'dispositionReady', 'effectivenessOwners'));
    }

    private function applicableIsoStandards(string $agendaTypeNames): array
    {
        return array_filter(ManagementReviewIsoConclusion::STANDARDS, fn ($standard) => stripos($agendaTypeNames, $standard) !== false);
    }

    public function saveIsoConclusion(Request $request, $id)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        abort_unless(Schema::hasTable('management_review_iso_conclusions'), 503);
        $fields = $request->validate([
            'standard' => 'required|in:'.implode(',', ManagementReviewIsoConclusion::STANDARDS),
            'edition' => 'required|string|max:120',
            'suitability' => 'required|string|max:4000',
            'adequacy' => 'required|string|max:4000',
            'effectiveness' => 'required|string|max:4000',
            'changes' => 'nullable|string|max:4000',
            'resources' => 'nullable|string|max:4000',
            'commitment' => 'nullable|required_with:commitment_owner,commitment_due|string|max:10000',
            'commitment_owner' => 'nullable|required_with:commitment,commitment_due|integer|exists:users,id,approved,1',
            'commitment_due' => 'nullable|required_with:commitment,commitment_owner|date_format:Y-m-d',
        ]);

        DB::transaction(function () use ($fields, $id) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            $names = ManagementAgendaType::whereIn('id', explode(',', (string) $meeting->agenda_type))->pluck('name')->implode(', ');
            abort_unless(in_array($fields['standard'], $this->applicableIsoStandards($names), true), 422);
            ManagementReviewIsoConclusion::updateOrCreate(
                ['schedule_id' => $meeting->id, 'standard' => $fields['standard']],
                array_diff_key($fields, array_flip(['standard', 'commitment', 'commitment_owner', 'commitment_due'])) + ['recorded_by' => Auth::user()->name ?: Auth::user()->email]
            );
            if (!empty($fields['commitment'])) {
                abort_unless(Schema::hasTable('management_review_decisions'), 503);
                $source = 'iso-'.\Illuminate\Support\Str::slug($fields['standard']);
                $action = ManagementReviewDecision::where('schedule_id', $meeting->id)->where('source', $source)->lockForUpdate()->first()
                    ?? new ManagementReviewDecision(['schedule_id' => $meeting->id, 'source' => $source]);
                abort_if($action->completed_at, 409);
                $action->fill([
                    'title' => $fields['standard'].' review commitment',
                    'decision' => $fields['commitment'],
                    'owner_id' => $fields['commitment_owner'],
                    'due_date' => $fields['commitment_due'],
                ])->save();
            }
        });

        return redirect(route('management.recordminutes', $id).'#iso-conclusions', 303)
            ->with('management_review_message', 'ISO conclusion saved.');
    }

    public function recordEffectiveness(Request $request, string $kind, $id)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $model = $kind === 'direct' ? new ManagementDirectReview : new ManagementReviewDecision;
        abort_unless(Schema::hasColumn($model->getTable(), 'effectiveness_due'), 503);
        $data = $request->validate([
            'result' => 'required|in:Effective,Partially effective,Ineffective',
            'evidence' => 'required|string|max:10000',
            'further_action' => 'nullable|required_with:further_owner,further_due|string|max:10000',
            'further_owner' => 'nullable|required_with:further_action,further_due|integer',
            'further_due' => 'nullable|required_with:further_action,further_owner|date_format:Y-m-d',
            'year' => 'nullable|integer|min:1901|max:2155',
        ]);
        if (!empty($data['further_action'])) {
            abort_unless(Schema::hasTable('management_direct_reviews'), 503);
            if ($data['result'] === 'Effective' || !$this->agendaReviewerQuery()->whereKey($data['further_owner'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['further_action' => 'Further action requires an eligible owner and a partially effective or ineffective outcome.']);
            }
        }
        $item = DB::transaction(function () use ($model, $id, $kind, $data, $request) {
            $item = $model->newQuery()->lockForUpdate()->findOrFail($id);
            abort_unless($item->completed_at && $item->effectiveness_due && !$item->effectiveness_checked_at, 409);
            $item->effectiveness_result = $data['result'].' · '.$data['evidence'];
            $item->effectiveness_checked_at = now();
            $item->effectiveness_checked_by = $request->user()->name ?: $request->user()->email;
            $item->save();
            if (!empty($data['further_action'])) {
                $actor = $request->user();
                ManagementDirectReview::create([
                    'submission_key' => (string) \Illuminate\Support\Str::uuid(),
                    'source' => 'effectiveness-'.$kind.'-'.$item->id,
                    'title' => $item->title,
                    'actor_guard' => Auth::guard('admin')->check() ? 'admin' : 'web',
                    'actor_id' => $actor->getAuthIdentifier(),
                    'actor_name' => $actor->name ?: $actor->email,
                    'action' => $data['further_action'],
                    'owner_id' => $data['further_owner'],
                    'due_date' => $data['further_due'],
                ]);
            }
            return $item;
        });

        $url = $kind === 'direct'
            ? route('management.actions', ['year' => $data['year'] ?? today('Asia/Riyadh')->year, 'source' => 'direct', 'carry' => 1])
            : route('management.recordminutes', $item->schedule_id).'#decision-'.$item->id;
        return redirect($url, 303)->with('management_review_message', 'Effectiveness check recorded.');
    }

    private function canReviewDirectly(): bool
    {
        return Auth::guard('admin')->check() || Gate::allows('management-review-meeting-controls');
    }

    public function saveDirectReview(Request $request)
    {
        $model = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        abort_unless(Schema::hasTable('management_direct_reviews'), 503);
        $evidenceReady = Schema::hasColumn('management_direct_reviews', 'input_evidence');
        $data = $request->validate([
            'input_evidence' => 'nullable|string|max:6000',
            'escalation' => 'nullable|in:escalate,resolve',
            'effectiveness_due' => 'nullable|required_with:expected_evidence|date_format:Y-m-d|after_or_equal:due_date',
            'expected_evidence' => 'nullable|required_with:effectiveness_due|string|max:10000',
            'submission_key' => 'required|uuid',
            'year' => 'required|integer|min:1901|max:2155',
            'source' => 'required|string|max:64',
            'reviewed' => 'nullable|boolean',
            'decision_origin' => 'nullable|boolean',
            'review_comment' => 'nullable|string|max:10000',
            'action' => 'nullable|required_with:owner_id,due_date|string|max:10000',
            'owner_id' => 'nullable|required_with:action,due_date|integer|min:1',
            'due_date' => 'nullable|required_with:action,owner_id|date_format:Y-m-d',
        ]);
        if (!$request->boolean('reviewed') && blank($data['review_comment'] ?? null) && blank($data['action'] ?? null) && empty($data['escalation'])) {
            return back()->withErrors(['direct_review' => 'Mark the item reviewed, add a comment, or assign an action.'])->withInput();
        }

        $input = collect(app(\App\Services\ManagementReviewInputs::class)->collect($model, $request->user(), false))
            ->firstWhere('source', $data['source']);
        abort_unless($input, 403);
        if (!empty($data['owner_id']) && !$this->agendaReviewerQuery()->whereKey($data['owner_id'])->exists()) {
            return back()->withErrors(['owner_id' => 'Choose an owner with access to Management Review.'])->withInput();
        }

        $extras = [];
        if ($evidenceReady) {
            if (empty($data['input_evidence'])) {
                return back()->withErrors(['direct_review' => 'Reload the Brief to capture current review evidence.'])->withInput();
            }
            try {
                $evidence = json_decode(Crypt::decryptString($data['input_evidence']), true);
            } catch (\Illuminate\Contracts\Encryption\DecryptException $error) {
                return back()->withErrors(['direct_review' => 'Reload the Brief to refresh the review evidence.'])->withInput();
            }
            abort_unless(($evidence['source'] ?? null) === $input['source']
                && ($evidence['scope_key'] ?? null) === $input['scope_key'], 422);
            if (!empty($data['effectiveness_due']) && empty($data['action'])) {
                return back()->withErrors(['action' => 'Assign an action before adding an effectiveness check.'])->withInput();
            }
            $extras = [
                'input_evidence' => json_encode($evidence),
                'escalated' => empty($data['escalation']) ? null : $data['escalation'] === 'escalate',
                'effectiveness_due' => $data['effectiveness_due'] ?? null,
                'expected_evidence' => $data['expected_evidence'] ?? null,
            ];
        }

        $actor = $request->user();
        DB::table('management_direct_reviews')->insertOrIgnore([
            'submission_key' => $data['submission_key'],
            'source' => $input['source'],
            'title' => $input['name'].' · '.$input['label'],
            'actor_guard' => Auth::guard('admin')->check() ? 'admin' : 'web',
            'actor_id' => $actor->getAuthIdentifier(),
            'actor_name' => $actor->name ?: $actor->email,
            'reviewed_at' => $request->boolean('reviewed') ? now() : null,
            'review_comment' => $data['review_comment'] ?? null,
            'action' => $data['action'] ?? null,
            'owner_id' => $data['owner_id'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ] + $extras);

        $anchor = !empty($data['action']) ? '#brief-actions-title'
            : ($request->boolean('decision_origin') ? '#brief-decisions-title' : '#review-input-'.$input['source']);
        return redirect(route('management.brief', ['year' => $data['year']]).$anchor, 303)
            ->with('management_review_message', 'Management review saved.');
    }

    public function completeDirectAction($id, Request $request)
    {
        $this->reviewModel();
        abort_unless(Schema::hasTable('management_direct_reviews'), 503);
        $data = $request->validate([
            'year' => 'required|integer|min:1901|max:2155',
            'completion_evidence' => 'nullable|string|max:10000',
        ]);
        $item = ManagementDirectReview::whereNotNull('action')->findOrFail($id);
        $actor = $request->user();
        abort_unless($this->canReviewDirectly() || ($actor instanceof User && (int) $actor->id === (int) $item->owner_id), 403);
        $evidence = Schema::hasColumn('management_direct_reviews', 'completion_evidence')
            ? ['completion_evidence' => $data['completion_evidence'] ?? null] : [];
        ManagementDirectReview::whereKey($id)->whereNull('completed_at')->update([
            'completed_at' => now(),
            'completed_by' => $actor->name ?: $actor->email,
        ] + $evidence);

        return redirect()->route('management.actions', ['year' => $data['year'], 'source' => 'direct', 'carry' => 1], 303)
            ->with('management_review_message', 'Direct follow-up marked complete.');
    }

    private function agendaReviewerQuery()
    {
        return User::where('approved', 1)->whereIn('id', DB::table('user_gates')->select('users_id')
            ->whereIn('key', ['management-all-pages', 'enable-all']));
    }

    public function requestAgendaReview(Request $request, $id, ManagementReviewBrief $brief)
    {
        $this->reviewModel();
        abort_unless(Schema::hasTable('management_agenda_reviews'), 503);
        $data = $request->validate([
            'topic_kind' => 'required|in:standing,decision',
            'topic_id' => 'required|integer|min:1',
            'reviewer_id' => 'required|integer|min:1',
            'replace_review_id' => 'nullable|integer|min:1',
            'response_due' => 'nullable|date_format:Y-m-d',
        ]);
        $reviewer = $this->agendaReviewerQuery()->findOrFail($data['reviewer_id']);
        $due = Schema::hasColumn('management_agenda_reviews', 'response_due')
            ? ['response_due' => $data['response_due'] ?? null] : [];
        $review = DB::transaction(function () use ($id, $data, $reviewer, $brief, $due) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            if ($data['topic_kind'] === 'standing') {
                $topic = $brief->agendaTopics($meeting)->firstWhere('id', $data['topic_id']);
                abort_unless($topic, 404);
                $title = $topic->points;
            } else {
                $title = ManagementReviewDecision::where('schedule_id', $meeting->id)->findOrFail($data['topic_id'])->title;
            }

            if (!empty($data['replace_review_id'])) {
                abort_unless($this->canReviewDirectly(), 403);
                $pending = ManagementAgendaReview::where('schedule_id', $id)
                    ->where('topic_kind', $data['topic_kind'])->where('topic_id', $data['topic_id'])
                    ->whereNull('reviewed_at')->lockForUpdate()->findOrFail($data['replace_review_id']);
                $duplicate = ManagementAgendaReview::where('schedule_id', $id)
                    ->where('topic_kind', $data['topic_kind'])->where('topic_id', $data['topic_id'])
                    ->where('reviewer_id', $reviewer->id)->where('id', '!=', $pending->id)->exists();
                if ($duplicate) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['reviewer_id' => 'That reviewer already has a request for this topic.']);
                }
                $pending->update(['reviewer_id' => $reviewer->id] + $due);
                return $pending;
            }

            return ManagementAgendaReview::firstOrCreate([
                'schedule_id' => $meeting->id,
                'topic_kind' => $data['topic_kind'],
                'topic_id' => $data['topic_id'],
                'reviewer_id' => $reviewer->id,
            ], ['requested_by' => Auth::user()->name, 'topic_title' => $title] + $due);
        });

        return redirect(route('management.recordminutes', $id).'#'.$review->topicAnchor(), 303)
            ->with('management_review_message', !empty($data['replace_review_id']) ? 'Agenda review reassigned.' : ($review->wasRecentlyCreated
                ? 'Agenda review requested.' : 'This review request is already recorded.'));
    }

    public function confirmAgendaReview(Request $request, $id, $reviewId)
    {
        $this->reviewModel();
        abort_unless(Schema::hasTable('management_agenda_reviews'), 503);
        $fields = $request->validate(['response_note' => 'nullable|string|max:10000']);
        $response = Schema::hasColumn('management_agenda_reviews', 'response_note')
            ? ['response_note' => $fields['response_note'] ?? null] : [];
        $reviewer = Auth::user();
        abort_unless($reviewer instanceof User, 403);
        $review = DB::transaction(function () use ($id, $reviewId, $reviewer, $response) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            $review = ManagementAgendaReview::where('schedule_id', $id)->where('reviewer_id', $reviewer->id)
                ->lockForUpdate()->findOrFail($reviewId);
            if (!$review->reviewed_at) {
                $review->update(['reviewed_at' => now()] + $response);
            }

            return $review;
        });

        return redirect(route('management.recordminutes', $id).'#'.$review->topicAnchor(), 303)
            ->with('management_review_message', 'Agenda item marked reviewed.');
    }

    public function myAgendaReviews()
    {
        $model = $this->reviewModel();
        $actor = Auth::user();
        $reviews = $actor instanceof User && Schema::hasTable('management_agenda_reviews')
            ? ManagementAgendaReview::where('reviewer_id', $actor->id)
                ->whereHas('meeting', fn ($query) => $query->where('status', '!=', 'Cancelled'))
                ->with('meeting')->orderByRaw('CASE WHEN reviewed_at IS NULL THEN 0 ELSE 1 END')
                ->latest('id')->paginate(25)
            : collect();

        return view('user.managementreview.my-agenda-reviews', compact('model', 'reviews'));
    }

    private function reviewAgendaSource($model, Request $request, string $source, ManagementReviewBrief $brief): array
    {
        abort_unless($brief->decisionsAvailable(), 503);
        $input = collect(app(\App\Services\ManagementReviewInputs::class)->collect($model, $request->user(), false))
            ->firstWhere('source', $source);
        abort_unless($input, 403);

        return $input;
    }

    public function addReviewAgendaItem(Request $request, $id, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $source = $request->validate(['source' => 'required|string|max:64'])['source'];
        $input = $this->reviewAgendaSource($model, $request, $source, $brief);

        $meeting = DB::transaction(function () use ($id, $source, $input) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            ManagementReviewDecision::firstOrCreate(
                ['schedule_id' => $meeting->id, 'source' => $source],
                ['title' => $input['name'].' · '.$input['label']]
            );
            return $meeting;
        });

        return redirect()->route('management.brief', ['year' => substr($meeting->date, 0, 4)], 303)
            ->with('management_review_message', 'Item added to the meeting agenda.');
    }

    public function saveReviewDecision(Request $request, $id, $decision, ManagementReviewBrief $brief)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        abort_unless($brief->decisionsAvailable(), 503);
        $effectivenessReady = Schema::hasColumn('management_review_decisions', 'effectiveness_due');
        $dispositionReady = Schema::hasColumn('management_review_decisions', 'disposition');
        $fields = $request->validate([
            'disposition' => 'nullable|in:recorded,deferred',
            'decision' => 'required|string|max:10000',
            'owner_id' => 'nullable|required_if:disposition,deferred|required_with:due_date,effectiveness_due|integer|exists:users,id,approved,1',
            'due_date' => 'nullable|required_if:disposition,deferred|required_with:owner_id,effectiveness_due|date_format:Y-m-d',
            'effectiveness_due' => 'nullable|required_with:expected_evidence|date_format:Y-m-d|after_or_equal:due_date',
            'expected_evidence' => 'nullable|required_with:effectiveness_due|string|max:10000',
        ]);
        DB::transaction(function () use ($id, $decision, $fields, $effectivenessReady, $dispositionReady) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            $item = ManagementReviewDecision::where('schedule_id', $id)->findOrFail($decision);
            abort_if($item->completed_at, 409);
            if ($effectivenessReady) {
                $item->effectiveness_due = $fields['effectiveness_due'] ?? null;
                $item->expected_evidence = $fields['expected_evidence'] ?? null;
            }
            if ($dispositionReady) {
                $item->disposition = $fields['disposition'] ?? 'recorded';
                $item->original_due_date = $item->original_due_date ?? $item->due_date ?? ($fields['due_date'] ?? null);
            }
            $item->fill(\Illuminate\Support\Arr::only($fields, ['decision', 'owner_id', 'due_date']) + ['owner_id' => null, 'due_date' => null])->save();
        });

        return redirect(route('management.recordminutes', $id).'#meeting-review-decisions', 303)
            ->with('management_review_message', 'Decision saved.');
    }

    public function completeReviewFollowUp(Request $request, $id, $decision, ManagementReviewBrief $brief)
    {
        $this->reviewModel();
        abort_unless($brief->decisionsAvailable(), 503);
        $fields = $request->validate(['completion_evidence' => 'nullable|string|max:10000']);
        $completionReady = Schema::hasColumn('management_review_decisions', 'completion_evidence');
        DB::transaction(function () use ($id, $decision, $fields, $completionReady) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_if($meeting->status === 'Cancelled', 409);
            $item = ManagementReviewDecision::where('schedule_id', $id)->findOrFail($decision);
            abort_unless($this->canReviewDirectly() || (Auth::user() instanceof User && (int) Auth::id() === (int) $item->owner_id), 403);
            abort_unless($item->owner_id && $item->due_date, 409);
            if (!$item->completed_at) {
                $item->completed_at = now();
                if ($completionReady) {
                    $item->completion_evidence = $fields['completion_evidence'] ?? null;
                    $item->completed_by = Auth::user()->email;
                }
                $item->save();
            }
        });

        return redirect(route('management.recordminutes', $id).'#meeting-review-decisions', 303)
            ->with('management_review_message', 'Follow-up marked complete.');
    }

    public function addminutesajax(Request $request, ManagementReviewBrief $brief)
    {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $fields = $request->validate([
            'agendalistid_value' => 'required|integer',
            'scheduleid_value' => 'required|integer',
            'add_minutes_value' => 'required|string|max:10000',
        ]);
        DB::transaction(function () use ($fields, $brief) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($fields['scheduleid_value']);
            abort_unless($meeting->status === 'Scheduled', 409);
            abort_unless($brief->agendaTopics($meeting)->firstWhere('id', $fields['agendalistid_value']), 404);
            ManagementReviewScheduleNote::updateOrCreate(
                ['schedule_id' => $meeting->id, 'agenda_list_id' => $fields['agendalistid_value']],
                ['minute_notes' => $fields['add_minutes_value']]
            );
        });
        return response()->json(['status' => 200, 'data' => null]);
    }

    public function getminutenotesajax(Request $request)
    {
        $this->reviewModel();
        ManagementReviewSchedule::findOrFail($request->input('schedule_id'));
        $agenda_list_id = $request->input('agenda_list_id');
        $schedule_id = $request->input('schedule_id');
        $notes = ManagementReviewScheduleNote::where('schedule_id',$schedule_id)
                                               ->where('agenda_list_id',$agenda_list_id)
                                               ->get();

        return response()->json([
                'status'=>200,
                'data'=>$notes,
            ]);

    }

    public function displayminutenotesajax(Request $request)
    {
        $this->reviewModel();
        ManagementReviewSchedule::findOrFail($request->input('schedule_id'));
        $agenda_list_id = $request->input('agenda_list_id');
        $schedule_id = $request->input('schedule_id');
        $notes = ManagementReviewScheduleNote::where('schedule_id',$schedule_id)
                                               ->where('agenda_list_id',$agenda_list_id)
                                               ->get();

        return response()->json([
                'status'=>200,
                'data'=>$notes,
            ]);

    }

  /**--Delete all review meeting--*/
    public function deletemanagementreviewmeeting(Request $request)
    {
        $this->reviewModel();
        abort_unless(Auth::guard('admin')->check() || Gate::allows('management-review-meeting-delete') || Gate::allows('delete-all'), 403);
        $fields = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|distinct']);
        abort_unless(Schema::hasColumn('management_review_schedules', 'archived_at'), 503);
        DB::transaction(function () use ($fields) {
            $meetings = ManagementReviewSchedule::whereIn('id', $fields['ids'])->lockForUpdate()->get();
            abort_unless($meetings->count() === count($fields['ids']) && $meetings->every(fn ($meeting) => $meeting->status !== 'Scheduled'), 409, 'Cancel scheduled meetings before archiving them.');
            foreach ($meetings as $meeting) {
                $meeting->archived_at = now();
                $meeting->archived_by = Auth::user()->email;
                $meeting->save();
            }
        });

        return response()->json(['status' => 200]);
    }

    private function updateScheduledMeeting($id, array $fields): void
    {
        DB::transaction(function () use ($id, $fields) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            abort_unless($meeting->status === 'Scheduled', 409);
            $meeting->update($fields);
        });
    }

  /**--Action Plans--*/

   public function addcorrective($id)
   {
        $datas = ManagementReviewSchedule::where('id', $id)->first();
        $departments = DB::table('departments')->get();
        $types = Type::all();
        $users = User::where('is_email_verified',true)->get();
        $models = DB::table('modenadisable')->first();
        return view('user.managementreview.addmanagementcorrective')
            ->withDepartments($departments)
            ->withTypes($types)
            ->withUsers($users)
            ->with('datas', $datas)
            ->with('model', $models);
   }



  public function insertcorrective(AddCorrectiveRequest $request)
  {
        $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $cer = 'NULL';
        $agreedaction = 'NULL';
        if ($request->hasFile('issue_file')) {
            $file_array = $request->file('issue_file');
            $array_len = count($file_array);
            $file = [];
            for ($i = 0; $i < $array_len; $i++) {
                $file_size = $file_array[$i]->getClientOriginalName();
                $file_ext = $file_array[$i]->getClientOriginalExtension();
                $new_file_name = $file_size;
                $destination_path = public_path('storage/issue_files');
                $file_array[$i]->move($destination_path, $new_file_name);
                $file[] = $new_file_name;
            }
            $cer = implode(',', $file);
        }
        $issuereviewers = DB::table('issuereviewers')->get();
        $representatives = DB::table('representatives')->get();

        $list = collect([]);
        foreach ($issuereviewers as $issuereviewer) {
            $list = $list->push($issuereviewer->email);
        }
        foreach ($representatives as $representative) {
            $list = $list->push($representative->email);
        }

        $reviewers = $list->unique();
        foreach ($reviewers as $reviewer) {
            if (Auth::user()->email == $reviewer) {
                $approvement = "yes";
                $processstage = "Approved";
                $status = "open";
                $approvedby = Auth::user()->employeeid;
                break;
            }
            if (Auth::user()->email != $reviewer) {
                $approvement = "no";
                $processstage = "Under Review";
                $status = "NULL";
                $approvedby = 'NULL';
            }
        }
        $review_schedule_id = $request->input('review_schedule_id');
        $category = $request->input('category');
        $categoryId = Categories::where('categoryname',$category)->value('id');
        if(!$categoryId){
            $catdata = array(
                'categoryname' => $category,
                'shortname' => "has",
                'created_at' => now(),
                'updated_at' => now()
            );
            Categories::insert($catdata);
            $categoryId = Categories::where('categoryname',$category)->value('id');
        }
        $typ    = $request->input('type');
        $department = $request->input('department');
        $title   =  $request->input('title');
        $observation = $request->input('observation');
        $agreedaction =  $request->input('agreedaction');
        $is_rc_analysis = $request->input('is_rc_analysis');
        $division = $request->input('division')??'0';
        $area = $request->input('area')??'0';
        $due_date =  $request->input('duedate');
        if ($request->frequency) {
            $freq = $request->input('frequency');
            $frequency = implode(',', $freq);
        } else $frequency = NULL;
        $responsibility = $request->input('responsibility');
        if ($request->notification) {
            $notify = $request->input('notification');
            $notification = implode(',', $notify);
        } else $notification = '';
        $postedby = $request->input('postedby');
        $name = DB::table('users')->where('employeeid', $postedby)->get();
        $issueId = app(\App\Services\PermanentModuleReferences::class)->next('corrective')[1];
        $postdate = date('d-m-Y h:i:s A', time());
        $review_date = date('Y-m-d', strtotime($postdate));
        $entry_reviewed_by = User::where('email',Auth::user()->email)->value('id');

        //inserting data to corrective table
        $corrective_data = array(
            'count' => '1',
            'issueid'=>$issueId,
            'category' => $categoryId,
            'type' => $typ,
            'department' =>'0',
            'correction_department' => $department,
            'title' => $title,
            'file' => $cer,
            'observation' => $observation,
            'correction_target_date' => $due_date,
            'frequency' => $frequency,
            'agreedaction' => $agreedaction,
            'postedby' => $postedby,
            'correction_responsibility' => $responsibility,
            'notification' => $notification,
            'approvement' => $approvement,
            'processstage' => 'Awaiting actions',
            'approvedby' => $approvedby,
            'status' => $status,
            'status' => $status,
            'postdate' => $postdate,
            'management_review_schedule_id'=>$review_schedule_id,
            'Monthlyfreq' => $review_date,
            'Weeklyfreq' => $review_date,
            'division_id' => $division,
            'area_id' => $area,
            'entry_reviewed_by' => $entry_reviewed_by,
            'entry_reviewed_by_date' =>date('Y-m-d'),
            'is_req_rc_analysis_management_review' => $is_rc_analysis,
            'created_at'=>now(),
            'updated_at' =>now()
        );
        DB::table('corrective')->insert($corrective_data);

        //fetching id from corrective table
        $correct_id = DB::table('corrective')->where('issueid', $issueId)->value('id');

        //inserting data to management_review_schedule_correctives table
        $data1 = [
            'corrective_id'=>$correct_id,
            'schedule_id'=>$review_schedule_id
        ];
        ManagementReviewScheduleCorrective::create($data1);
           //inserting data to multiplecorr_issues table
        $new_files = explode(',', $cer);
        foreach ($new_files as $new_file) {
            $data2  = array('id' => $correct_id, 'issue_file' =>  $new_file);
            DB::table('multiplecorr_issues')->insert($data2);
        }
        $depname = Departments::where('id',$department)->value('departmentname');
        $type = Type::where('id',$typ)->value('name');
        $user_exists= DB::table('users')->where('employeeid', $postedby)->first();

        if($user_exists)
        {
            $user_name = DB::table('users')->where('employeeid', $postedby)->value('name');
        }
        else
        {
            $user_name = Auth::user()->name;
        }

       //sending mail
        $check = 0;
        foreach ($reviewers as $reviewer) {
            if (Auth::user()->email == $reviewer) {
                $check = 1;
                $corr_respon_emails = EmailNotification::where('module', 'correctiveaction')
                        ->where('item', 'Corrective Response Notification')
                        ->where('is_blocked', false)
                        ->first();
                if ($corr_respon_emails) {
                    // Sending Mail(Responsibility Notification) To responsibile HOD
                    $mailData = array(
                        'email_content' => $corr_respon_emails->email_content,
                        'item' => $corr_respon_emails->item,
                        'issueid' => $issueId,
                        'name' => $user_name,
                        'type' =>  $type,
                        'department' =>  $depname,
                        'duedate' => date("d/m/Y", strtotime($due_date))
                    );
                    if ($responsibility) {
                        // Mail::to($responsibility)->send(new CorrectiveResponseNotification($mailData));
                    }
                    if($notification){
                        $notificationemails = explode(',', $notification);
                        if (count($notificationemails)>0) {
                            // Mail::to($notificationemails)->send(new CorrectiveResponseNotification($mailData));
                        }
                    }
                    //sending mail for participants and management participants
                    $corrective_respon_userdatas = EmailNotificationsUserDetails::where('notification_id', $corr_respon_emails->id)->get();
                    if (count($corrective_respon_userdatas) > 0) {
                        $adminaddedusers = $corrective_respon_userdatas->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if (count($userdatas) > 0) {
                            // Mail::to($userdatas)->send(new CorrectiveResponseNotification($mailData));
                        }
                    }
                } else {
                    Session::flash('msg', 'Mail Sending Blocked for Corrective Response Notification');
                }
                // Sending Mail(AddIssue Notification) To Other HOD
                $corrective_add_emails = EmailNotification::where('module', 'correctiveaction')
                    ->where('item', 'Corrective Issue Added')
                    ->where('is_blocked', false)
                    ->first();
                if ($corrective_add_emails) {
                    $mailData = array(
                        'email_content' => $corr_respon_emails->email_content,
                        'item' => $corr_respon_emails->item,
                        'issueid' => $issueId,
                        'name' => $user_name,
                        'type' =>  $type,
                        'department' =>  $depname,
                        'duedate' => date("d/m/Y", strtotime($due_date))
                    );
                    if ($notification && $notification != '') {
                        $noti = explode(',', $notification);
                        if (count($noti) > 0) {
                            // Mail::to($noti)->send(new CorrectiveAddIssue($mailData));
                        }
                    }

                    //sending mail for participants and management participants
                    $corrective_add_userdatas = EmailNotificationsUserDetails::where('notification_id', $corrective_add_emails->id)->get();
                    if (count($corrective_add_userdatas) > 0) {
                        $adminaddedusers = $corrective_add_userdatas->pluck('user_id')->toArray();
                        $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                        if (count($userdatas) > 0) {
                            // Mail::to($userdatas)->send(new CorrectiveAddIssue($mailData));
                        }
                    }
                } else {
                    Session::flash('msg', 'Mail Sending Blocked for Add Corrective Issue');
                }
            }
        }
        if ($check == 0) {
            $corr_iss_await_emails = EmailNotification::where('module', 'correctiveaction')
                ->where('item', 'Corrective Issue Awaiting Approval')
                ->where('is_blocked', false)
                ->first();
            if ($corr_iss_await_emails) {
                $issue_rev_emails = IssueReviewer::pluck('email')->toArray();
                $mailData = array(
                    'issueid' => $issueId,
                    'name' => $user_name,
                    'type' =>  $type,
                    'email_content' => $corr_iss_await_emails->email_content,
                    'item' => $corr_iss_await_emails->item,
                    'department' =>  $depname,
                    'duedate' => date("d/m/Y", strtotime($due_date))
                );
                if (count($issue_rev_emails) > 0) {
                    // Mail::to($issue_rev_emails)->send(new CorrectiveIssueAwaitingApproval($mailData));
                }
                //sending mail for participants and management participants
                $corrective_await_userdatas = EmailNotificationsUserDetails::where('notification_id', $corr_iss_await_emails->id)->get();
                if (count($corrective_await_userdatas) > 0) {
                    $adminaddedusers = $corrective_await_userdatas->pluck('user_id')->toArray();
                    $userdatas = User::whereIn('id', $adminaddedusers)->pluck('email')->toArray();
                    if (count($userdatas) > 0) {
                        // Mail::to($userdatas)->send(new CorrectiveIssueAwaitingApproval($mailData));
                    }
                }
            } else {
                Session::flash('msg', 'Mail Sending Blocked for Corrective Issue Awaiting Approval');
            }
        }
        Session::flash('messages', "Action plans added successfully");
        $models = DB::table('modenadisable')->First();
        return redirect()->back()->with('model', $models);

  }

   /**--change Schedule--*/
  public function updateschedule(Request $request)
  {
      $this->reviewModel();
      abort_unless($this->canReviewDirectly(), 403);
      $fields = $request->validate(['date_value' => 'required|date_format:Y-m-d', 'time_value' => 'required|date_format:H:i,H:i:s', 'schedule_id_value' => 'required|integer']);
      $new_date = $fields['date_value'];
      $new_time = $fields['time_value'];
      $schedule_id = $fields['schedule_id_value'];
      $data = array(
                       'date'=>$new_date,
                       'time'=>$new_time,
                    );
       $this->updateScheduledMeeting($schedule_id, $data);

      $s_datas = ManagementReviewSchedule::where('id',$schedule_id)->first();
      $participants = ManagementReviewScheduleParticipant::where('schedule_id',$schedule_id)->pluck('participants_id')->toArray();
      $management_participants = ManagementReviewScheduleManagementParticipant::where('schedule_id',$schedule_id)->pluck('manage_participant_id')->toArray();



    //sending mail for participants and management participants
      $emails = EmailNotification::where('module','managementreview')
                                                            ->where('item','Management Review Meeting Change schedule')
                                                            ->where('is_blocked',false)
                                                            ->first();
       if($emails)
        {
            foreach($participants as $participant)
            {
                $name = User::where('id',$participant)->value('name');
                $email = User::where('id',$participant)->value('email');
                $emaildata = array(
                                    'name' => $name,
                                    'email_content'=>$emails->email_content,
                                    'item'=>$emails->item,
                                    'date' => date("d/m/Y", strtotime($new_date)),
                                    'time'=>$new_time,
                                    );
                \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingChangeSchedule($emaildata), 'managementreview');
            }

            if($s_datas->management_participants_other_email==NULL)
            {
                foreach($management_participants as $mparticipant)
                {
                    $name = User::where('id',$mparticipant)->value('name');
                    $email = User::where('id',$mparticipant)->value('email');
                    $emaildata = array(
                                        'name' => $name,
                                        'email_content'=>$emails->email_content,
                                        'item'=>$emails->item,
                                        'date' => date("d/m/Y", strtotime($new_date)),
                                        'time'=>$new_time,
                                        );
                    \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingChangeSchedule($emaildata), 'managementreview');
                }

            }
            else
            {
                $email = $s_datas->management_participants_other_email;
                $emaildata = array(
                                  'name' => $s_datas->management_participants_other,
                                  'email_content'=>$emails->email_content,
                                  'item'=>$emails->item,
                                  'date' => date("d/m/Y", strtotime($s_datas->date)),
                                  'time'=>$s_datas->time,
                                  'reason'=>$request->input('cancel_reason_value'),
                                );
                \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingChangeSchedule($emaildata), 'managementreview');
            }

                $userdatas = EmailNotificationsUserDetails::where('notification_id',$emails->id)->get();
                if(count($userdatas) > 0)
                {
                    $adminaddedusers = array();
                    foreach($userdatas as $userdata)
                    {
                      array_push($adminaddedusers,$userdata->user_id);
                    }

                    foreach($adminaddedusers as $adminaddeduser)
                    {
                        $name = User::where('id',$adminaddeduser)->value('name');
                        $email = User::where('id',$adminaddeduser)->value('email');
                        $emaildata = array(
                                            'name' => $name,
                                            'email_content'=>$emails->email_content,
                                            'item'=>$emails->item,
                                            'date' => date("d/m/Y", strtotime($new_date)),
                                            'time'=>$new_time,
                                          );
                        \App\Services\ModuleMailer::sendAfterSave($email, new ManagementReviewMeetingChangeSchedule($emaildata), 'managementreview');
                    }
                }
        }
       else
       {
        return response()->json([
                    'status'=>503,
                    'data'=>$emails,
                ]);
       }

      return response()->json([
              'status'=>200,
              'data'=>null,
          ]);

  }

 /**--close--*/
    public function meetingcompleted(Request $request, $id, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        abort_unless($this->canReviewDirectly(), 403);
        $fields = $request->validate(['attendance' => 'required|string|max:4000', 'signoff' => 'accepted']);
        DB::transaction(function () use ($id, $brief, $fields, $model, $request) {
            $meeting = ManagementReviewSchedule::lockForUpdate()->findOrFail($id);
            if ($meeting->status === 'Completed') {
                return;
            }
            abort_unless($meeting->status === 'Scheduled', 409);
            $names = ManagementAgendaType::whereIn('id', explode(',', (string) $meeting->agenda_type))->pluck('name')->implode(', ');
            $checks = $brief->closeoutGaps($meeting, $this->applicableIsoStandards($names));
            if ($checks) {
                throw \Illuminate\Validation\ValidationException::withMessages(['closeout' => array_values($checks)]);
            }
            $snapshot = $brief->snapshot($meeting);
            $snapshot['attendance'] = $fields['attendance'];
            $snapshot['approved_by'] = Auth::user()->email;
            $snapshot['version'] = 2;
            $snapshot['review_inputs'] = collect(app(\App\Services\ManagementReviewInputs::class)->collect($model, $request->user()))
                ->where('scope_key', 'organization')->map(fn ($input) => \Illuminate\Support\Arr::only($input, ['source', 'label', 'count', 'fingerprint', 'url']))->values()->all();
            $meeting->brief_snapshot = $snapshot;
            $meeting->status = 'Completed';
            $meeting->save();
        });

        return redirect()->route('management.recordminutes', $id, 303)
            ->with('management_review_message', 'Minutes approved and meeting completed.');
    }


    private function reviewYears(int $year)
    {
        return ManagementReviewSchedule::query()->selectRaw('YEAR(date) as review_year')
            ->distinct()->pluck('review_year')->filter()->map(fn ($value) => (int) $value)
            ->push($year)->unique()->sortDesc()->values();
    }

    public function analysis(Request $request, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        $permissions = app(RequestPermissions::class);
        abort_unless(Auth::guard('admin')->check()
            || $permissions->allows(Auth::user(), 'management-analysis-page')
            || $permissions->allows(Auth::user(), 'enable-all'), 403);

        $filters = $request->validate([
            'year' => 'nullable|integer|min:1901|max:2155',
            'view' => 'nullable|in:decisions',
        ]);
        $today = today('Asia/Riyadh');
        $year = (int) ($filters['year'] ?? $today->year);
        $years = $this->reviewYears($today->year)->push($year)->unique()->sortDesc();
        $comparisonYears = $years->filter(fn ($value) => $value <= $year)->take(5)->values()->all();
        $decisionsAvailable = $brief->decisionsAvailable();
        $series = $brief->yearlyAnalysis($comparisonYears, $today->toDateString(), $decisionsAvailable);
        $directAvailable = Schema::hasTable('management_direct_reviews');
        if ($directAvailable) {
            $directActions = ManagementDirectReview::whereNotNull('action')->whereNull('completed_at')
                ->where('due_date', '<', $today->toDateString());
            if (!$this->canReviewDirectly()) {
                $directActions->where('owner_id', $request->user()->getAuthIdentifier());
            }
            $directCounts = $directActions->selectRaw('YEAR(created_at) AS review_year, COUNT(*) AS total')
                ->whereBetween('created_at', [min($comparisonYears).'-01-01', (max($comparisonYears) + 1).'-01-01'])
                ->groupBy('review_year')->pluck('total', 'review_year');
            foreach ($series as $metricYear => &$counts) {
                $counts['direct_overdue'] = (int) $directCounts->get($metricYear, 0);
            }
            unset($counts);
        }
        $view = $filters['view'] ?? null;
        $decisions = $view === 'decisions' && $decisionsAvailable
            ? $brief->recordedDecisions($this->reviewMeetingIds($year))->with('owner')->latest('updated_at')->latest('id')
                ->paginate(25)->appends($filters) : collect();

        return view('user.managementreview.analysis', compact(
            'model', 'year', 'years', 'series', 'today', 'view', 'decisions', 'decisionsAvailable', 'directAvailable'
        ));
    }

    private function reviewMeetingIds(int $year)
    {
        return ManagementReviewSchedule::select('id')->whereYear('date', $year)->where('status', '!=', 'Cancelled');
    }

    public function followUpActions(Request $request, ManagementReviewBrief $brief)
    {
        $model = $this->reviewModel();
        $filters = $request->validate([
            'year' => 'nullable|integer|min:1901|max:2155',
            'status' => 'nullable|in:overdue',
            'source' => 'nullable|in:all,meeting,direct',
            'carry' => 'nullable|boolean',
            'action_id' => 'nullable|integer|min:1',
        ]);
        $today = today('Asia/Riyadh');
        $year = (int) ($filters['year'] ?? $today->year);
        $years = $this->reviewYears($today->year)->push($year)->unique()->sortDesc();
        $carry = $request->boolean('carry');
        $overdueOnly = ($filters['status'] ?? null) === 'overdue';
        $source = $filters['source'] ?? 'all';
        $actions = $source !== 'direct'
            ? $brief->actions($this->reviewMeetingIds($year), null, $carry ? $year.'-01-01' : null, $overdueOnly)
            : null;
        $directActions = collect();
        $canReviewDirectly = $this->canReviewDirectly();
        $effectivenessReady = $source !== 'meeting' && Schema::hasColumn('management_direct_reviews', 'effectiveness_due');
        if ($source !== 'meeting' && Schema::hasTable('management_direct_reviews')) {
            $direct = ManagementDirectReview::whereNotNull('action')->with('owner');
            if (!empty($filters['action_id'])) {
                $direct->whereKey($filters['action_id']);
            } else {
                $direct->where(function ($scope) use ($year, $carry, $effectivenessReady) {
                    $scope->whereYear('created_at', $year);
                    if ($carry) {
                        $scope->orWhere(function ($prior) use ($year, $effectivenessReady) {
                            $prior->where('created_at', '<', $year.'-01-01')->where(function ($pending) use ($effectivenessReady) {
                                $pending->whereNull('completed_at');
                                if ($effectivenessReady) {
                                    $pending->orWhere(fn ($check) => $check->whereNotNull('effectiveness_due')->whereNull('effectiveness_checked_at'));
                                }
                            });
                        });
                    }
                });
            }
            if (!$canReviewDirectly) {
                $direct->where('owner_id', $request->user()->getAuthIdentifier());
            }
            if ($overdueOnly) {
                $direct->whereNull('completed_at')->where('due_date', '<', $today->toDateString());
            }
            $directActions = $direct->orderByRaw('CASE WHEN completed_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('due_date')->latest('id')->paginate(25)->appends($filters);
        }

        $originIds = $directActions->pluck('source')->map(function ($key) {
            return preg_match('/^effectiveness-meeting-([0-9]+)$/D', $key, $matches) ? (int) $matches[1] : null;
        })->filter()->unique();
        $originMeetings = $originIds->isEmpty() ? collect() : ManagementReviewDecision::whereIn('id', $originIds)->pluck('schedule_id', 'id');
        $effectivenessOwners = $effectivenessReady && $canReviewDirectly && $directActions->isNotEmpty()
            ? $this->agendaReviewerQuery()->orderBy('name')->get(['id', 'name']) : collect();
        $directCompletionReady = $source !== 'meeting' && Schema::hasColumn('management_direct_reviews', 'completion_evidence');
        return view('user.managementreview.actions', compact(
            'model', 'year', 'years', 'today', 'carry', 'overdueOnly', 'source', 'actions', 'directActions', 'canReviewDirectly', 'effectivenessReady', 'directCompletionReady', 'effectivenessOwners', 'originMeetings'
        ));
    }
}
