<?php

namespace App\Http\Controllers;

use App\Environment;
use App\Ohs;
use App\Services\AssessmentIllustrations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssessmentPhotoController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }

    public static function path(string $module, int $assessment, int $item): string
    {
        return 'assessment-photos/'.hash('sha256', DB::connection()->getDatabaseName())."/{$module}/{$assessment}/{$item}.image";
    }

    private function authorizeItem(string $module, int $assessment, int $item): void
    {
        $environmental = $module === 'aspect';
        abort_unless(Gate::allows($environmental ? 'envi-all-pages' : 'hsr-all-pages') || Gate::allows('enable-all'), 403);
        $flag = $environmental ? 'enviaspects' : 'ohsrisk';
        abort_unless((int) DB::table('modenadisable')->value($flag) === 1, 404);
        $parent = $environmental
            ? Environment::whereIn('status', ['Review Pending', 'Reviewed', 'Approved', 'Rejected', 'Approved Aspect'])->where('Eid', $assessment)
            : Ohs::where('id', $assessment);
        abort_unless($parent->exists(), 404);
        $items = $environmental
            ? DB::table('enviaspects')->where('Eid', $assessment)->where('slno', $item)
            : DB::table('ohsrisk')->where('ohs_id', $assessment)->where('id', $item);
        abort_unless($items->exists(), 404);
    }

    public function show(string $module, int $assessment, int $item)
    {
        $this->authorizeItem($module, $assessment, $item);
        $disk = Storage::disk('local');
        $path = self::path($module, $assessment, $item);
        abort_unless($disk->exists($path), 404);

        $file = $disk->path($path);
        $image = @getimagesize($file);
        $mime = $image['mime'] ?? null;
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($file, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function illustrationSheet(string $sheet)
    {
        abort_unless(in_array($sheet, AssessmentIllustrations::ARTWORK_SHEETS, true), 404);
        $file = base_path('public/images/assessment/'.$sheet.'.webp');
        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function selectIllustration(Request $request, string $module, int $assessment, int $item)
    {
        $this->authorizeItem($module, $assessment, $item);
        $environmental = $module === 'aspect';
        abort_unless(Gate::allows($environmental ? 'edit-enviaspect' : 'edit-health') || Gate::allows('edit-all'), 403);
        $library = app(\App\Services\AssessmentIllustrations::class);
        $choices = $library->choices($module);
        abort_if($choices->isEmpty(), 503);
        $value = $library->value($request->input('standard_visual'), $choices);
        DB::table($environmental ? 'enviaspects' : 'ohsrisk')
            ->where($environmental ? 'Eid' : 'ohs_id', $assessment)
            ->where($environmental ? 'slno' : 'id', $item)
            ->update(['standard_visual' => $value]);

        return back()->with('assessment_photo_saved', 'Illustration selection saved.');
    }

    public function store(Request $request, string $module, int $assessment, int $item)
    {
        $this->authorizeItem($module, $assessment, $item);
        abort_unless(Gate::allows($module === 'aspect' ? 'edit-enviaspect' : 'edit-health') || Gate::allows('edit-all'), 403);
        $request->validate(['assessment_photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000']);

        $disk = Storage::disk('local');
        $path = self::path($module, $assessment, $item);
        $temporary = $disk->putFileAs(dirname($path), $request->file('assessment_photo'), (string) Str::uuid());
        abort_unless($temporary, 500, 'The photo could not be saved.');
        try {
            abort_unless(rename($disk->path($temporary), $disk->path($path)), 500, 'The photo could not be saved.');
        } finally {
            if ($disk->exists($temporary)) {
                $disk->delete($temporary);
            }
        }

        return back()->with('assessment_photo_saved', 'Photo saved. Open Quick View to see it.');
    }
}
