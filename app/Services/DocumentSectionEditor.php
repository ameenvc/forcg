<?php

namespace App\Services;

use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
class DocumentSectionEditor
{
    const MAX_ROWS = 30;
    const MAX_HTML = 2000000;
    private $purifier;
    public function clean(string $html) : string
    {
        if (!$this->purifier) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            $config->set('HTML.SafeIframe', true);
            $config->set('URI.SafeIframeRegexp', '~^https://(?:www\\.youtube(?:-nocookie)?\\.com/embed/|player\\.vimeo\\.com/video/)~');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'data' => true]);
            $config->set('HTML.TargetNoopener', true);
            $config->set('HTML.TargetNoreferrer', true);
            $directory = storage_path('framework/cache/htmlpurifier');
            if (!is_dir($directory)) {
                mkdir($directory, 0750, true);
            }
            $config->set('Cache.SerializerPath', $directory);
            $dataScheme = new \HTMLPurifier_URIScheme_data();
            $dataScheme->allowed_types['image/webp'] = true;
            \HTMLPurifier_URISchemeRegistry::instance()->register('data', $dataScheme);
            $this->purifier = new \HTMLPurifier($config);
        }
        return $this->purifier->purify($html);
    }
    public function meaningful(string $html) : bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return preg_replace('/[\\s\\x{00a0}\\x{200b}]+/u', '', $text) !== '' || preg_match('/<(?:img|iframe)\\b[^>]*\\bsrc\\s*=/i', $html) === 1;
    }
    public function save(string $kind, array $data)
    {
        $draft = $kind === 'draft';
        $parentClass = $draft ? \App\GovernanceHubDraft::class : \App\GovernanceHub::class;
        $sectionClass = $draft ? \App\GovernanceHubDraftContent::class : \App\GovernanceHubDocumentContent::class;
        $rowClass = $draft ? \App\GovernanceHubDraftContentRichText::class : \App\GovernanceHubDocumentContentRichText::class;
        return DB::transaction(function () use($draft, $parentClass, $sectionClass, $rowClass, $data) {
            $document = $parentClass::where('id', $data['document_id'])->where('is_deleted', false)->lockForUpdate()->firstOrFail();
            if ($sectionClass::where('document_id', $document->id)->where('is_deleted', false)->where('title', $data['title'])->exists()) {
                throw ValidationException::withMessages(['title' => 'A section with this title already exists in this document.']);
            }
            $section = new $sectionClass();
            $section->document_id = $document->id;
            $section->title = $data['title'];
            $section->doctype_id = $document->doctype_id ?: 0;
            $section->type = \App\Doctype::where('id', $document->doctype_id)->value('typename') ?: $document->type;
            $section->is_deleted = false;
            if (Schema::hasColumn($section->getTable(), 'position')) {
                $section->position = 1 + (int) $sectionClass::where('document_id', $document->id)->max('position');
            }
            $section->save();
            $hasPosition = Schema::hasColumn((new $rowClass())->getTable(), 'position');
            foreach ($data['rich_text'] as $index => $html) {
                $row = new $rowClass();
                $row->content_id = $section->id;
                $row->{$draft ? 'draft_id' : 'document_id'} = $document->id;
                $row->responsibility = $data['responsibility'][$index] ?? null;
                $row->rich_text = $html;
                $row->is_deleted = false;
                if ($hasPosition) {
                    $row->position = $index + 1;
                }
                $row->save();
            }
            if ($draft) {
                $document->status = 'Under Draft';
                foreach (['reviewed_by' => 'no', 'approved_by' => 'no', 'approved_date' => null] as $field => $value) {
                    if (Schema::hasColumn($document->getTable(), $field)) {
                        $document->{$field} = $value;
                    }
                }
                $document->save();
                if (Schema::hasTable('governance_hub_drafts_reviewer_details')) {
                    $columns = Schema::getColumnListing('governance_hub_drafts_reviewer_details');
                    $reset = array_intersect_key(['reviewed_status' => 0, 'reviewed_date' => null, 'draft_rejected' => 0, 'draft_reject_reason' => null], array_flip($columns));
                    if ($reset) {
                        DB::table('governance_hub_drafts_reviewer_details')->where('draft_id', $document->id)->update($reset);
                    }
                }
                if (Schema::hasColumn('governance_generations', 'approval_digest')) {
                    DB::table('governance_generations')->where('draft_id', $document->id)->update(['approval_digest' => null, 'updated_at' => now()]);
                }
            }
            return $section;
        });
    }
}
