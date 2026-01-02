<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BankTransferPaymentController extends Controller
{
    public function changeStatus(Request $request, $id) { return redirect()->back(); }
    public function orderDestroy($id) { return redirect()->back(); }
    public function action($id) { return redirect()->back(); }
}
