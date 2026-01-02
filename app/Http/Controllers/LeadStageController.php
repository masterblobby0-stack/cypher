<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LeadStageController extends Controller
{
    public function index() { return view('lead_stages.index'); }
    public function create() { return view('lead_stages.create'); }
    public function store(Request $request) { return redirect()->back(); }
    public function show($id) { return view('lead_stages.show'); }
    public function edit($id) { return view('lead_stages.edit'); }
    public function update(Request $request, $id) { return redirect()->back(); }
    public function destroy($id) { return redirect()->back(); }
    public function order(Request $request) { return response()->json(['success' => true]); }
}
