<?php

namespace App\Http\Controllers;

use App\User;
use App\Customer;
use App\CustomerDetail;
use App\CustomerHistory;
use App\EmailNotification;
use App\EmailNotificationsUserDetails;
use App\Http\Requests\Customer\AjaxEvaluationRequest;
use App\Http\Requests\Customer\AjaxSendMailRequest;
use App\Http\Requests\Customer\ExcelUploadRequest;
use App\Imports\CustomersImport;
use App\Mail\CustomerSatisfactionEmbeddedForm;
use App\Mail\CustomerSatisfactionNotifyUsers;
use App\ModenaDisable;
use App\Services\CustomerSurveyFields;
use Illuminate\Support\Facades\Gate;
use Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\BaseController;

class CustomerSatisfactionController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */

    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa'])->except(['showQuestions', 'ajaxEvaluation', 'surveyAttachment']);
    }

    private const SURVEY_TYPES = ['product' => 'Product', 'service' => 'Service', 'project' => 'Project'];

    public function register()
    {
        $canSend = Gate::allows('customer-send-survey');
        return view('user.customer.register', [
            'model' => ModenaDisable::first(),
            'app_url' => BaseController::addSlashToEndOfURL(),
            'canSendSurvey' => $canSend,
            'requestFields' => $canSend ? app(CustomerSurveyFields::class)->forPage('request_survey_modal', 'target') : collect(),
            'surveyTypes' => self::SURVEY_TYPES,
            'questionCounts' => CustomerDetail::where('is_deleted', false)->whereIn('score', [5, 10, 15])
                ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
        ]);
    }

    private function questions(?string $type)
    {
        return CustomerDetail::where('is_deleted', false)->whereIn('score', [5, 10, 15])
            ->when($type, function ($query, $type) { $query->where('type', $type); })
            ->orderBy('id')->get();
    }

    private function questionnaireVersion($questions): string
    {
        return hash('sha256', $questions->map(function ($item) {
            return [$item->id, $item->question, $item->score];
        })->toJson());
    }

    public function showQuestions(Request $request, int $id, ?string $type = null)
    {
        abort_unless($type === null || isset(self::SURVEY_TYPES[$type]), 404);
        $questions = $this->questions($type);
        $fields = app(CustomerSurveyFields::class);
        $invitation = $fields->invitation($request, $id, $type);
        return view('user.customer.show_questions', [
            'model' => ModenaDisable::first(),
            'data' => Customer::where('is_deleted', false)->findOrFail($id),
            'customer_details' => $questions,
            'invitation' => $invitation,
            'fieldService' => $fields,
            'displayFields' => $fields->forPage('show_questions', 'display'),
            'brand' => app(\App\Services\ExportBranding::class)->resolve(),
            'questionnaireVersion' => $this->questionnaireVersion($questions),
            'type' => $type,
        ]);
    }

    public function ajaxEvaluation(AjaxEvaluationRequest $request): array
    {
        $customer = Customer::where('is_deleted', false)->findOrFail($request->input('id'));
        $type = $request->input('type');
        $invitation = app(CustomerSurveyFields::class)->invitation($request, $customer->id, $type);
        $questions = $this->questions($type);
        $ids = $questions->pluck('id')->map('intval')->all();
        $ratings = array_values($request->input('qstn'));
        $submittedIds = $request->input('question_ids');

        $version = $request->input('questionnaire_version');
        if (!$ids || count($ratings) !== count($ids)
            || ($version !== null && !hash_equals($this->questionnaireVersion($questions), $version))
            || ($submittedIds !== null && array_map('intval', array_values($submittedIds)) !== $ids)) {
            throw ValidationException::withMessages(['qstn' => 'The questionnaire has changed. Reload the survey and answer each question.']);
        }

        $answers = [];
        $commentErrors = [];
        $score = 0;
        $totalWeight = 0;
        $notApplicable = 0;
        foreach ($questions as $index => $question) {
            $rating = (string) $ratings[$index];
            $weight = (int) $question->score;
            if (in_array($rating, ['0.1', '0.2', '0.3', '0.4'], true)) {
                $score += (float) $rating * $weight;
                $totalWeight += $weight;
            } elseif ($rating === (string) $weight) {
                $notApplicable++;
            } else {
                throw ValidationException::withMessages(['qstn' => 'Choose one of the available ratings for every question.']);
            }
            $comment = trim((string) $request->input('question_comments.'.$question->id));
            if ($request->boolean('switch') && in_array($rating, ['0.1', '0.2'], true) && $comment === '') {
                $commentErrors['question_comments.'.$question->id] = 'Explain your rating for question '.($index + 1).'.';
            }
            $answers[] = ['question_id' => $question->id, 'question' => $question->question, 'rating' => $rating, 'weight' => $weight, 'comment' => $comment];

        }
        if ($commentErrors) {
            throw ValidationException::withMessages($commentErrors);
        }
        if ($notApplicable > count($ids) / 2 || $totalWeight <= 0) {
            throw ValidationException::withMessages(['qstn' => 'Select Not applicable for no more than half of the questions.']);
        }

        $score = round($score / (0.4 * $totalWeight) * 100, 2);
        if ($request->boolean('switch')) {
            CustomerHistory::create([
                'customer_id' => $customer->id,
                'filled_by_name' => $request->input('filled_by_name'),
                'filled_by_position' => $request->input('filled_by_position'),
                'comment' => $request->input('comment'),
                'evaluation_date' => now(),
                'overall_score' => $score,
                'status' => BaseController::calculateStatus($score),
                'type' => $type,
                'answers' => $answers,
                'survey_register_id' => $invitation->id ?? null,
            ]);

            $this->notifySurveyReviewers($customer, $request);
        }
        return ['data' => ['score' => $score], 'error' => null];
    }

    private function notifySurveyReviewers(Customer $customer, Request $request): void
    {
        $notification = EmailNotification::where('module', 'customer_satisfaction')
            ->where('item', 'Customer Satisfaction new survey response')->where('is_blocked', false)->first();
        if (!$notification) return;

        $users = EmailNotificationsUserDetails::where('notification_id', $notification->id)->pluck('user_id');
        $emails = User::where('approved', 1)->whereIn('id', $users)->pluck('email')->filter()->all();
        if (!$emails) return;

        $data = [
            'filled_by_name' => $request->input('filled_by_name'),
            'filled_by_position' => $request->input('filled_by_position'),
            'name' => $customer->customer, 'location' => $customer->location,
            'id' => $customer->id, 'app_url' => BaseController::addSlashToEndOfURL(),
        ];
        \App\Services\ModuleMailer::sendAfterSave($emails, new CustomerSatisfactionNotifyUsers($data), 'customersatisfaction');
    }

    public function ajaxGetCustomerDetails(Request $request): array
    {
        $type = $request->input('type');

        $customer_details = CustomerDetail::where('is_deleted', false)->where(function ($query) use ($type) {
            if ($type) {
                return $query->where('type', $type);
            }
            return $query;
        })
            ->get();

        $data['customer_details'] = $customer_details;

        return [
            "data" => $data,
            "error" => null,
        ];
    }

    public function history(int $id)
    {
        $customer = Customer::where('is_deleted', false)->findOrFail($id);
        $responses = CustomerHistory::where('customer_id', $id)->where('is_deleted', false)
            ->with('customerSurveyRegister')->latest('evaluation_date')->latest('id')->get();
        $fields = app(CustomerSurveyFields::class);
        return view('user.customer.history', [
            'model' => ModenaDisable::first(), 'customer' => $customer, 'data' => $responses,
            'fieldService' => $fields,
            'displayFields' => $fields->forPage('history', 'display'),
        ]);
    }

    public function analysis(Request $request)
    {
        abort_unless(auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['customer-analysis-page', 'enable-all']), 403);
        $filters = $request->validate([
            'type' => 'nullable|in:product,service,project',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $query = DB::table('customer_histories as responses')
            ->join('customer', 'customer.id', '=', 'responses.customer_id')
            ->where('responses.is_deleted', false)->where('customer.is_deleted', false);
        if (!empty($filters['type'])) $query->where('responses.type', $filters['type']);
        if (!empty($filters['from'])) $query->whereDate('responses.evaluation_date', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate('responses.evaluation_date', '<=', $filters['to']);

        $rows = (clone $query)->selectRaw('customer.id, customer.customer, responses.type, count(*) as responses, avg(responses.overall_score) as average_score, max(responses.evaluation_date) as latest_date')
            ->groupBy('customer.id', 'customer.customer', 'responses.type')->orderBy('customer.customer')->orderBy('responses.type')->get();
        $summary = $query->selectRaw("count(*) as total, avg(responses.overall_score) as average_score, sum(case when responses.status in ('poor', 'below_average') then 1 else 0 end) as below_average")->first();

        return view('user.customer.analysis', [
            'model' => ModenaDisable::first(), 'rows' => $rows, 'summary' => $summary,
            'filters' => $filters, 'surveyTypes' => self::SURVEY_TYPES,
        ]);
    }

    public function surveyAttachment(Request $request, int $id, string $type, int $field, int $index)
    {
        $fields = app(CustomerSurveyFields::class);
        Customer::where('is_deleted', false)->findOrFail($id);
        $invitation = $fields->invitation($request, $id, $type);
        $configured = $fields->forPage('show_questions', 'display')->firstWhere('id', $field);
        abort_unless($invitation && $configured, 404);
        return $fields->download($configured, $invitation, $index);
    }

    public function historyAttachment(int $id, int $response, int $field, int $index)
    {
        $fields = app(CustomerSurveyFields::class);
        Customer::where('is_deleted', false)->findOrFail($id);
        $invitation = CustomerHistory::where('customer_id', $id)->where('is_deleted', false)
            ->findOrFail($response)->customerSurveyRegister;
        $configured = $fields->forPage('history', 'display')->firstWhere('id', $field);
        abort_unless($invitation && (int) $invitation->customer_id === $id && $configured, 404);
        return $fields->download($configured, $invitation, $index);
    }

    public function ajaxShortUrl(Request $request): array
    {
        Gate::authorize('customer-send-survey');
        $data = $request->validate(['id' => 'required|integer', 'type' => 'required|in:product,service,project']);
        Customer::where('is_deleted', false)->findOrFail($data['id']);
        $invitation = $this->createSurveyInvitation($request, $data['id'], $data['type']);

        return ['data' => $invitation, 'error' => null];
    }

    private function createSurveyInvitation(Request $request, int $customer, string $type, ?string $emails = null): string
    {
        if ($this->questions($type)->isEmpty()) {
            throw ValidationException::withMessages(['type' => 'This survey type has no active questions.']);
        }
        $invitation = app(CustomerSurveyFields::class)->create($request, $customer, $type, $emails);
        return route('customer.showQstn', ['id' => $customer, 'type' => $type, 'invitation' => $invitation->survey_register_uid]);
    }

    public function ajaxSendMail(AjaxSendMailRequest $request): array
    {
        $id = $request->input('id');
        $type = $request->input('type');
        $customer_emails = $request->input('customer_emails');
        $customer_emails = array_unique(array_map('trim', explode(',', $customer_emails)));
        $customer = Customer::where('is_deleted', false)->findOrFail($id);
        $surveyLink = $this->createSurveyInvitation($request, $id, $type, implode(',', $customer_emails));
        $name = ucfirst($customer->customer);

        $app_url = BaseController::addSlashToEndOfURL();
        $company = app(\App\Services\ExportBranding::class)->resolve()['name'] ?: BaseController::getCompanyFromAppRUL();

        $data = [];
        $data['id'] = $id;
        $data['type'] = $type;
        $data['app_url'] = $app_url;
        $data['name'] = $name;
        $data['company'] = $company;
        $data['survey_link'] = $surveyLink;

        try {
            Mail::to($customer_emails)->send(new CustomerSatisfactionEmbeddedForm($data));
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
            Log::warning('Customer satisfaction email transport failed.', [
                'customer_id' => $id,
                'transport_code' => $exception->getCode(),
            ]);

            return ['data' => null, 'error' => 'The survey email could not be sent.'];
        }

        return [
            'data' => $surveyLink,
            'error' => null,
        ];
    }

    public function importTemplate()
    {
        abort_unless($this->canImport(), 403);
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getActiveSheet()->fromArray([['company', 'location', 'product', 'email', 'phone', 'customer_survey_emails']]);
        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'customer-import-template.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function excelUpload(ExcelUploadRequest $request)
    {
        abort_unless($this->canImport(), 403);
        try {
            $rows = Excel::toArray(new CustomersImport, $request->file('excel_data'))[0] ?? [];
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $exception) {
            throw ValidationException::withMessages(['excel_data' => 'The workbook could not be read.']);
        }

        $payload = [];
        $products = \App\Product::pluck('product', 'id');
        $productIds = $products->mapWithKeys(function ($name, $id) { return [mb_strtolower(trim($name)) => $id]; });
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            if (!array_filter($row, function ($value) { return trim((string) $value) !== ''; })) continue;
            $input = array_map(function ($value) { return trim((string) $value); }, $row);
            $validator = \Illuminate\Support\Facades\Validator::make($input, [
                'company' => 'required|string|max:255', 'product' => 'required|string|max:2000',
                'email' => 'required|email|max:255', 'location' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:100', 'customer_survey_emails' => 'nullable|string|max:2000',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['excel_data' => 'Row '.$line.' — '.$validator->errors()->first()]);
            }
            $surveyEmails = array_values(array_filter(array_map('trim', explode(',', $input['customer_survey_emails'] ?? ''))));
            foreach ($surveyEmails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw ValidationException::withMessages(['excel_data' => 'Row '.$line.' — a survey email address is invalid.']);
                }
            }
            $ids = [];
            foreach (explode(',', $input['product']) as $name) {
                $name = trim($name);
                $id = $products->has($name) ? $name : $productIds->get(mb_strtolower($name));
                if (!$id) throw ValidationException::withMessages(['excel_data' => 'Row '.$line.' — product or service "'.$name.'" is not in the catalog.']);
                $ids[] = $id;
            }
            $payload[] = [
                'customer' => $input['company'], 'location' => $input['location'] ?? '',
                'product' => implode(',', array_unique($ids)), 'email' => mb_strtolower($input['email']),
                'phone' => $input['phone'] ?? '', 'customer_survey_emails' => implode(',', array_unique($surveyEmails)),
            ];
        }
        if (!$payload) throw ValidationException::withMessages(['excel_data' => 'The workbook contains no customer records.']);

        DB::transaction(function () use ($payload) {
            foreach ($payload as $customer) {
                $matches = Customer::where('is_deleted', false)->where('email', $customer['email'])->orderBy('id')->limit(2)->lockForUpdate()->get();
                if ($matches->count() > 1) {
                    throw ValidationException::withMessages(['excel_data' => 'More than one existing customer uses '.$customer['email'].'. Resolve the duplicate contact before importing.']);
                }
                if ($matches->isNotEmpty()) $matches->first()->update($customer);
                else Customer::create($customer + ['country_id' => 0, 'state_id' => 0, 'is_deleted' => false]);
            }
        });
        return back()->with('msg', count($payload).' customer rows imported.');
    }

    private function canImport(): bool
    {
        return auth('admin')->check() || \Illuminate\Support\Facades\Gate::any(['edit-complaint', 'edit-all']);
    }
}
