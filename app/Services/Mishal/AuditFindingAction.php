<?php

namespace App\Services\Mishal;

use App\Http\Controllers\AuditFindingWorkflowController;
use App\Issue;
use App\Services\AuditFindingActions;
use App\Services\ModuleRecordVersion;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AuditFindingAction
{
    private function operation(string $tool): string
    {
        return $tool === 'audit.finding.assign' ? 'assign' : 'progress';
    }

    public function schema($tool): array
    {
        $fields = [ActionFields::field('finding','Finding record ID or exact reference','text',[],true,['max'=>190])];
        if ($this->operation($tool) === 'assign') {
            $fields[] = ActionFields::field('owners','Responsible people (comma-separated employee email addresses)','text',[],true,['max'=>1500]);
        } else {
            $fields[] = ActionFields::field('progress','Implementation progress','select',ActionFields::options([0=>'0%',25=>'25%',50=>'50%',75=>'75%']));
            $fields[] = ActionFields::field('notes','Implementation notes','textarea',[],true,['max'=>900]);
        }
        return $fields;
    }

    public function seed($tool, $message, array $fields, array $schema): array
    {
        if (preg_match('/\bfinding\s+#?([\pL\pN]+(?:[-\/.][\pL\pN]+)*|\d+)\b/iu', $message, $match)
            && preg_match('/\d/', $match[1])) {
            $fields['finding'] = $match[1];
        }
        return $fields;
    }

    public function prepare($tool, array $fields): array
    {
        $fields = ActionFields::validate($fields, $this->schema($tool), true);
        $task = $this->operation($tool);
        abort_unless(Schema::hasTable('issues'), 503, 'The audit finding register is unavailable.');
        $reference = trim($fields['finding']);
        $records = Issue::where('category','Internal Audit')->where(function ($query) use ($reference) {
            $query->where('issueid', $reference);
            if (ctype_digit($reference)) $query->orWhere('id', (int) $reference);
        })->limit(2)->get();
        if ($records->count() !== 1 || !app(AuditFindingActions::class)->allows($records->first(), $task)) {
            throw ValidationException::withMessages(['finding'=>'Choose an audit finding you can update using this workflow.']);
        }
        $record = $records->first();
        $raw = DB::table('issues')->where('id',$record->id)->first();
        $payload = ['_record_version'=>app(ModuleRecordVersion::class)->token($raw)];
        $summary = [
            ['label'=>'Finding','value'=>($record->issueid ?: '#'.$record->id).' · '.$record->title],
            ['label'=>'Current due date','value'=>$record->duedate ?: 'Unspecified'],
        ];
        if ($task === 'assign') {
            $emails = array_values(array_unique(array_filter(array_map('trim', explode(',', $fields['owners'])))));
            $owners = User::where('approved',true)->where('is_email_verified',true)->whereIn('email',$emails)->orderBy('id')->get();
            if (!$emails || count($emails) > 50 || $owners->count() !== count($emails)
                || $owners->contains(function ($owner) { return !filter_var($owner->email, FILTER_VALIDATE_EMAIL); })
                || ($record->processstage === 'HOD Review awaiting' && $owners->contains('id', (int) $record->hod_user))) {
                throw ValidationException::withMessages(['owners'=>'Choose active, verified employees who are eligible to own the finding.']);
            }
            $payload['responsible_ids'] = $owners->pluck('id')->all();
            $summary[] = ['label'=>'Proposed owners','value'=>$owners->pluck('name')->implode(', ')];
        } else {
            $payload += ['progress'=>$fields['progress'],'implementation_notes'=>$fields['notes']];
            $summary[] = ['label'=>'Proposed progress','value'=>$fields['progress'].'%'];
            $summary[] = ['label'=>'Implementation notes','value'=>$fields['notes']];
        }

        return ['data'=>['id'=>(int) $record->id,'reference'=>$record->issueid ?: '#'.$record->id,'payload'=>$payload],
            'summary'=>$summary,'record_count'=>1,'notices'=>['The finding’s due date stays as shown. The audit workflow sends its usual notifications.']];
    }

    public function execute($tool, array $prepared, $runId): array
    {
        $data = $prepared['data'];
        $request = Request::create('/', 'POST', $data['payload'] + ['id'=>$data['id']]);
        $request->setLaravelSession(app('session.store'));
        $route = new Route('POST', '/', ['uses'=>AuditFindingWorkflowController::class.'@save']);
        $route->defaults('finding_task', $this->operation($tool));
        $route->bind($request);
        $request->setRouteResolver(function () use ($route) { return $route; });
        app(AuditFindingWorkflowController::class)->save($request);

        return ['records'=>[['id'=>$data['id'],'reference'=>$data['reference'],'url'=>route('user.actionsystem.detailopen',$data['id'])]],
            'message'=>'Audit finding updated through the existing workflow.'];
    }
}
