<?php

namespace App\Http\Controllers;

use App\Config;
use Illuminate\Http\Request;

class ConfigController extends Controller
{
    public function editProductName(Request $request)
    {
        abort_unless(auth('admin')->check(), 403);
        $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required','string','max:255']
        ]);
        $name = $request->input('name');
        $id = $request->input('id');

        Config::where('module', 'customer_satisfaction')->findOrFail($id)->update([
            'name' => strtolower($name)
        ]);

        return [
            'data' => null,
            'error' => null
        ];
    }
}
