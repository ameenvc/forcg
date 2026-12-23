<?php

namespace App\Services;

use App\GovernanceHubComment;
use App\GovernanceHubCommentViewedDetail;
use App\GovernanceHubDraftComment;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GovernanceCommentNotifications
{
    private function query(string $kind)
    {
        $model = $kind === 'draft' ? GovernanceHubDraftComment::class : GovernanceHubComment::class;

        return $model::where('is_deleted',false)->whereHas('documentdetails', function ($document) {
            $document->where('is_deleted',false);
        });
    }

    private function sessionKey(Request $request, string $kind): string
    {
        return 'governance_comments.'.($request->user() instanceof User ? 'user' : 'admin').'.'.$request->user()->id.'.'.$kind;
    }

    public function latest(Request $request, string $kind): array
    {
        $comments = $this->query($kind)->with(['documentdetails','user','admin'])->latest('id')->limit(10)->get();
        $seen = (array) $request->session()->get($this->sessionKey($request,$kind),[]);
        if ($kind === 'published' && $request->user() instanceof User) {
            $seen = array_merge($seen, GovernanceHubCommentViewedDetail::where('user_id',$request->user()->id)
                ->whereIn('comment_id',$comments->pluck('id'))->pluck('comment_id')->all());
        }

        return ['items'=>$comments,'unread'=>$comments->pluck('id')->diff($seen)->values()->all()];
    }

    public function markRead(Request $request, string $kind, array $ids): void
    {
        $seen = DB::transaction(function () use ($request,$kind,$ids) {
            $visible = $this->query($kind)->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->pluck('id');
            if ($kind === 'published' && $request->user() instanceof User) {
                foreach ($visible as $id) {
                    GovernanceHubCommentViewedDetail::firstOrCreate(['comment_id'=>$id,'user_id'=>$request->user()->id]);
                }
            }
            return $visible->all();
        });

        $key = $this->sessionKey($request,$kind);
        $seen = array_values(array_unique(array_merge((array) $request->session()->get($key,[]),$seen)));
        rsort($seen,SORT_NUMERIC);
        $request->session()->put($key,array_slice($seen,0,100));
    }
}
