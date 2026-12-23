<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OhsControlReview
{
    public function validateNewRisks(Request $request): void
    {
        $data = $request->validate([
            'doc' => 'required|array|min:1|max:100',
            'doc.*.hazards' => 'required|string|max:2000',
            'doc.*.affect' => 'required|string|max:2000',
            'doc.*.OrS' => 'required|integer|between:1,4',
            'doc.*.OrL' => 'required|integer|between:1,4',
            'doc.*.RS' => 'required|integer|between:1,4',
            'doc.*.RL' => 'required|integer|between:1,4',
            'doc.*.additional' => 'nullable|string|max:2000',
            'doc.*.control_tier' => 'nullable|in:elimination,substitution,engineering,administrative,ppe',
            'doc.*.control_reason' => 'nullable|string|min:10|max:500',
        ]);

        $rows = $request->input('doc');
        $errors = [];
        foreach ($data['doc'] as $index => $risk) {
            $highRisk = $risk['OrS'] * $risk['OrL'] >= 8 || $risk['RS'] * $risk['RL'] >= 8;
            $tier = $risk['control_tier'] ?? null;
            if (!$tier) {
                if ($highRisk) {
                    $errors["doc.$index.control_tier"] = 'Select the strongest proposed control for each high-risk hazard.';
                }
                continue;
            }
            $reason = trim($risk['control_reason'] ?? '');
            if ($highRisk && in_array($tier, ['administrative', 'ppe'], true) && mb_strlen($reason) < 10) {
                $errors["doc.$index.control_reason"] = 'Consider substitution or engineering controls. If neither is feasible, record why before submitting.';
                continue;
            }
            $method = $tier === 'ppe' ? 'PPE (personal protective equipment)' : ucfirst($tier);
            $note = ($highRisk ? 'High-risk control review: ' : 'Control method: ').$method.'.';
            if ($reason !== '') {
                $note .= ' Rationale: '.$reason;
            }
            $additional = trim((string) ($rows[$index]['additional'] ?? ''));
            $merged = $additional === '' ? $note : $additional."\n\n".$note;
            if (mb_strlen($merged) > 2000) {
                $errors["doc.$index.additional"] = 'Shorten the proposed controls to leave room for the selected control method and rationale.';
                continue;
            }
            $rows[$index]['additional'] = $merged;
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $request->merge(['doc' => $rows]);
    }
}
