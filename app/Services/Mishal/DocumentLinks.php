<?php

namespace App\Services\Mishal;

use App\Masterdoc;
use App\Services\DocumentWorkspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentLinks
{
    public function answer(string $message, array $history): ?array
    {
        $candidate = $this->reference($message);
        $question = preg_match('/^\s*(?:what|which|how|where|can|could|does|is)\b/i', $message);
        $lookup = preg_match('/\b(?:link|url|open|find|do (?:we|you) have|is there|are there|asking about)\b/i', $message)
            && preg_match('/\b(?:procedure|document|policy|sop)\b/i', $message);
        if (!$lookup && !($candidate && $question && preg_match('/\b(?:procedure|policy|sop(?:-[a-z0-9]+)+)\b/i', $message))) {
            // Accept a bare document number as the answer to Michael's clarification.
            $previous = end($history);
            if (($previous['role'] ?? null) !== 'assistant'
                || strpos($previous['content'] ?? '', 'Which document do you mean?') !== 0
                || !preg_match('/^\s*([a-z0-9]+(?:[-\/.][a-z0-9]+)+)[?!. ]*$/i', $message, $match)) {
                return null;
            }
            return $this->search($match[1]);
        }

        $candidate = $candidate ?? $this->topic($message);
        if (!$candidate && preg_match('/\b(?:that|this|it|asking about)\b/i', $message)) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? null) === 'user') {
                    $candidate = $this->reference($turn['content']) ?? $this->topic($turn['content']);
                    break;
                }
            }
        }
        return $this->search($candidate ?? '', true);
    }

    public function search(string $candidate, bool $allowPartial = false): array
    {
        $result = ['mode' => 'guided', 'checks' => [], 'sources' => []];
        if (!Schema::hasTable('modenadisable')
            || (int) DB::table('modenadisable')->value('documentmanagement') !== 1
            || !app(DocumentWorkspace::class)->canAccess(Auth::user())) {
            return $result + ['answer' => 'Document links require access to Document Management.'];
        }

        if (!$candidate) {
            return $result + ['answer' => 'Which procedure do you mean? Send its title in quotes or its document number, and I’ll look for its record in Document Management.'];
        }
        if (!Schema::hasTable((new Masterdoc)->getTable())) {
            return $result + ['answer' => 'The document register is unavailable.'];
        }

        $availableColumns = Schema::getColumnListing((new Masterdoc)->getTable());
        $columns = array_intersect(['id', 'docnumber', 'document', 'status', 'revnumber', 'nrevnumber', 'ch_approved', 'effective_date', 'department', 'type'], $availableColumns);
        $registered = Masterdoc::query()->where(function ($query) {
            $query->whereNull('status')->orWhereNotIn('status', ['Removal Request Approved', 'Deleted']);
        });
        $records = (clone $registered)->where('docnumber', $candidate)->orderBy('id')->limit(6)->get($columns);
        if ($records->isEmpty()) {
            $records = (clone $registered)->where('document', $candidate)->orderBy('id')->limit(6)->get($columns);
        }
        if ($records->isEmpty() && $allowPartial && mb_strlen($candidate) >= 3) {
            $escaped = strtr($candidate, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $records = (clone $registered)->whereRaw("LOWER(document) LIKE ? ESCAPE '!'", ['%'.mb_strtolower($escaped).'%'])
                ->orderBy('document')->orderBy('id')->limit(6)->get($columns);
        }
        if ($records->isEmpty()) {
            return $result + ['answer' => 'I couldn’t find a matching document. Check the title or send the document number.'];
        }

        $numbers = $records->pluck('docnumber')->map(fn ($value) => strtolower(trim((string) $value)))->unique();
        $sameDocument = $numbers->count() === 1 && $numbers->first() !== '';
        if ($records->count() > 1 && !$sameDocument) {
            $result['checks'] = $records->map(fn ($record) => $record->docnumber.' · '.$record->document)->unique()->take(5)->values()->all();
            return $result + ['answer' => 'Which document do you mean? Send its document number.'];
        }

        $preferred = null;
        if ($records->count() > 1) {
            $scopes = $records->map(fn ($record) => [
                strtolower(trim((string) $record->department)),
                strtolower(trim((string) $record->type)),
            ])->unique();
            $result['warning'] = 'Document version conflict: More than one record is registered under this document number.';
            if ($scopes->count() > 1) {
                $result['checks'] = $records->map(fn ($record) => implode(' · ', array_filter([$record->department, $record->type])) ?: 'Scope unavailable')->unique()->take(5)->values()->all();
                return $result + ['answer' => 'Which department or document type applies to your work? The matched records have different scopes.'];
            }
            $preferred = $this->latestEffectiveRecord($records);
            if ($preferred) {
                $records = $records->sortByDesc(fn ($record) => $record->id === $preferred->id);
            }
        }

        foreach ($records->take(5) as $record) {
            $status = [$record->status ?: 'Registered'];
            if ($record->revnumber !== null) {
                $status[] = 'Revision '.$record->approvedRevision()['number'];
            }
            if ($record->effective_date) {
                $status[] = 'Effective date at registration '.$record->effective_date;
            }
            $result['sources'][] = ['reference' => $record->docnumber ?: '#'.$record->id, 'title' => $record->document,
                'module' => 'Document Management', 'status' => implode(' · ', $status),
                'url' => route('doc.record', ['kind' => 'master', 'id' => $record->id])];
        }

        if ($preferred) {
            return $result + ['answer' => 'The first record has the latest effective date in force as recorded in the register ('.$preferred->effective_date.'). Open that record and confirm the applicable instructions.'];
        }
        if ($records->count() > 1) {
            return $result + ['answer' => 'The recorded effective dates do not establish a single current version. Please confirm the applicable version with your System Admin or Safety Officer.'];
        }
        return $result + ['answer' => 'Here’s the matching document record. Open it to verify the applicable instructions and limits.'];
    }

    private function latestEffectiveRecord($records): ?Masterdoc
    {
        if ($records->count() >= 6 || $records->contains(function (Masterdoc $record) {
            $date = (string) $record->effective_date;
            return !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))
                || $record->ch_approved === 'YES'
                || preg_match('/\b(?:draft|pending|awaiting|rejected|obsolete|archived)\b/i', (string) $record->status);
        })) {
            return null;
        }

        $today = today('Asia/Riyadh')->toDateString();
        $effective = $records->filter(fn (Masterdoc $record) => $record->effective_date <= $today)->sortByDesc('effective_date')->values();
        if ($effective->isEmpty() || ($effective->count() > 1 && $effective[0]->effective_date === $effective[1]->effective_date)) {
            return null;
        }

        return $effective->first();
    }

    private function topic(string $text): ?string
    {
        if (preg_match('/\b(?:procedure|document|policy)\s+(?:for|on|about)\s+([^?!.,]{3,90})[?!.]?$/iu', trim($text), $match)
            || preg_match('/\b(?:have|find|there)\s+(?:any\s+|an?\s+|the\s+)?([^?!.,]{3,90}?)\s+(?:procedure|policy|sop)\s*[?!.]?$/iu', trim($text), $match)) {
            return trim($match[1]);
        }

        return null;
    }

    private function reference(string $text): ?string
    {
        if (preg_match('/\b(SOP(?:-[A-Z0-9]+){1,6})\b/i', $text, $match)
            || preg_match('/["“]([^"”]{2,190})["”]/u', $text, $match)
            || preg_match('/\b(?:document|procedure|policy)(?:\s+(?:number|no\.?|id))?\s+([a-z0-9]+(?:[-\/.][a-z0-9]+)+)\b/i', $text, $match)) {
            return trim($match[1]);
        }

        return null;
    }
}
