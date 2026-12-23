<?php

namespace App\Http\Controllers;

use App\Services\SidebarPreferences;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class SidebarPreferencesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:web,admin', 'mfa']);
    }
    public function update(Request $r, SidebarPreferences $preferences)
    {
        $keys = $preferences->keys();
        $data = $r->validate(['version' => 'required|integer|min:0', 'mode' => 'required|in:frequent,manual,default', 'pins' => 'present|array|max:40', 'pins.*' => ['string', Rule::in($keys)], 'order' => 'present|array|max:40', 'order.*' => ['string', Rule::in($keys)]]);
        return response()->json($preferences->write($data))->header('Cache-Control', 'private, no-store');
    }
    public function visit(Request $r, SidebarPreferences $preferences)
    {
        $data = $r->validate(['module' => ['required', 'string', Rule::in($preferences->keys())]]);
        return response()->json($preferences->write($data, true))->header('Cache-Control', 'private, no-store');
    }
}
