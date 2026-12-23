<?php

namespace App\Services\Mishal;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WordingSuggestions
{
    public const TABLE = 'mishal_wording_suggestions';
    public const OPERATIONS = [
        'navigate' => 'Open the register',
        'total' => 'Count listed records',
        'open' => 'Count open records',
        'overdue' => 'Count overdue records',
        'due_today' => 'Count records due today',
    ];

    public function ready(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    public function destinations(array $context): array
    {
        $keys = app(ProductHelp::class)->availableNavigationKeys($context);
        $entries = app(RecordIndex::class)->entries($context, $keys);

        return array_filter($entries, fn ($entry) => $entry['kind'] !== 'menu');
    }

    public function submit(array $input): bool
    {
        $admin = Auth::guard('admin')->check();
        $actor = Auth::guard($admin ? 'admin' : 'web')->id();
        abort_unless($actor && $this->ready(), 403);

        return DB::table(self::TABLE)->insertOrIgnore([
            'phrase' => trim($input['phrase']),
            'phrase_hash' => $this->hash($input['phrase']),
            'destination' => $input['destination'],
            'operation' => $input['operation'],
            'status' => 'pending',
            'submitted_by_type' => $admin ? 'admin' : 'web',
            'submitted_by' => $actor,
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }

    public function decide(int $id, string $status, array $destinations): bool
    {
        abort_unless(Auth::guard('admin')->check() && $this->ready(), 403);
        $suggestion = DB::table(self::TABLE)->where('id', $id)->first();
        abort_unless($suggestion, 404);
        $from = ['approved' => 'pending', 'rejected' => 'pending', 'revoked' => 'approved'];

        if (!isset($from[$status]) || ($status === 'approved' && !isset($destinations[$suggestion->destination]))) {
            return false;
        }

        return DB::table(self::TABLE)->where('id', $id)->where('status', $from[$status])->update([
            'status' => $status,
            'reviewed_by' => Auth::guard('admin')->id(),
            'reviewed_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }

    public function answer(string $message, array $context): ?array
    {
        if (mb_strlen($message) > 150 || !$this->ready()) {
            return null;
        }

        $suggestion = DB::table(self::TABLE)->where('phrase_hash', $this->hash($message))
            ->where('status', 'approved')->first(['destination', 'operation']);
        if (!$suggestion || !isset(self::OPERATIONS[$suggestion->operation])) {
            return null;
        }

        $entry = $this->destinations($context)[$suggestion->destination] ?? null;
        if (!$entry) {
            return ['mode'=>'guided', 'answer'=>'This register is unavailable with your current access.', 'checks'=>[], 'sources'=>[]];
        }

        if ($suggestion->operation === 'navigate') {
            return ['mode'=>'guided', 'answer'=>'Open '.$entry['label'].'.', 'checks'=>[], 'sources'=>[],
                'help_links'=>[['label'=>'Open '.$entry['label'], 'url'=>$entry['url']]]];
        }

        return app(WorkflowGuidance::class)->indexedCount($entry, $suggestion->operation, $context);
    }

    private function hash(string $phrase): string
    {
        $phrase = trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($phrase)));

        return hash('sha256', $phrase);
    }
}
