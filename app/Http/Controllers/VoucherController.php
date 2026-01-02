<?php

namespace App\Http\Controllers;
use App\Models\Package;
use App\Models\Voucher;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use App\Helpers\CustomHelper;

class VoucherController extends Controller
{

    public function index(Request $request)
{
    if (Auth::user()->can('manage voucher')) {
        $query = Voucher::where('created_by', Auth::user()->creatorId())
            ->with('package')
            ->orderBy('created_at', 'desc');

        // Apply status filter
        if ($request->has('status') && $request->status !== '') {
            if ($request->status === 'used') {
                $query->where('status', 1);
            } elseif ($request->status === 'unused') {
                $query->where('status', 0);
            }
        }

        // Apply search filter
        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('used_by', 'like', "%{$search}%")
                  ->orWhereHas('package', function($q2) use ($search) {
                      $q2->where('name_plan', 'like', "%{$search}%");
                  });
            });
        }

        // Apply package filter
        if ($request->has('package') && $request->package !== '') {
            $query->whereHas('package', function($q) use ($request) {
                $q->where('name_plan', $request->package);
            });
        }

        $vouchers = $query->paginate(15)->withQueryString();

        // Get stats (always total counts, not filtered)
        $stats = [
            'total' => Voucher::where('created_by', Auth::user()->creatorId())->count(),
            'used' => Voucher::where('created_by', Auth::user()->creatorId())->where('status', 1)->count(),
            'unused' => Voucher::where('created_by', Auth::user()->creatorId())->where('status', 0)->count(),
        ];

        $arrPackage = Package::where('created_by', Auth::user()->creatorId())
            ->where('type', 'Hotspot')
            ->pluck('name_plan')
            ->toArray();

        return view('voucher.index', compact('vouchers', 'arrPackage', 'stats'));
    } else {
        ToastMagic::error('Permission denied.');
        return redirect()->back();
    }
}

    public function store(Request $request)
    {
        $request->validate([
            'code_type' => 'required|in:manual,auto',
            'package'   => 'required',
            'phone_number' => 'nullable|required_if:send_sms,1',
        ]);

        $package = Package::where('type', 'Hotspot')
            ->where('name_plan', $request->package)
            ->where('created_by', Auth::user()->creatorId())
            ->first();

        if (!$package) {
            ToastMagic::error('Package not found.');
            return redirect()->back();
        }

        $createdVouchers = [];

        if ($request->code_type == 'manual') {
            $code = $request->manualCode;
            $voucher = Voucher::create([
                'code'           => strtoupper($code),
                'package_id'     => $package->id,
                'is_compensation'=> $request->has('is_compensation'),
                'created_by'     => Auth::user()->id,
            ]);
            $createdVouchers[] = $voucher;
        } else {
            $quantity = $request->quantity ?? 1;
            for ($i = 0; $i < $quantity; $i++) {
                $generatedCode = strtoupper(Str::random(6));
                $voucher = Voucher::create([
                    'code'           => $generatedCode,
                    'package_id'     => $package->id,
                    'is_compensation'=> $request->has('is_compensation'),
                    'created_by'     => Auth::user()->id,
                ]);
                $createdVouchers[] = $voucher;
            }
        }

        // Send SMS if requested
        if ($request->has('send_sms') && $request->send_sms && $request->phone_number) {
            $this->sendAccessCodesSMS($createdVouchers, $request->phone_number, $package);
        }

        ToastMagic::success('Access Code(s) created successfully!');
        return redirect()->route('voucher.index');
    }

    /**
     * Send access codes via SMS
     */
    protected function sendAccessCodesSMS($vouchers, $phone, $package)
    {
        $codes = collect($vouchers)->pluck('code')->implode(', ');
        $count = count($vouchers);
        
        $message = "Your WiFi Access Code" . ($count > 1 ? "s" : "") . " for {$package->name_plan}: {$codes}. Valid for {$package->validity} {$package->validity_unit}.";
        
        CustomHelper::sendAutoSMS($phone, $message, Auth::user()->creatorId());
    }

    public function show(string $id)
    {
        if (Auth::user()->can('manage voucher')) {
            $voucher = Voucher::where('id', $id)
                ->where('created_by', Auth::user()->creatorId())
                ->with('package')
                ->firstOrFail();

            return view('voucher.show', compact('voucher'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function destroy(string $id)
    {
        if (Auth::user()->can('delete voucher')) {
            $voucher = Voucher::findOrFail($id);
            $voucher->delete();
            ToastMagic::success('Access Code deleted successfully!');
            return redirect()->back();
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function massDeleteUsed()
    {
        if (Auth::user()->can('delete voucher')) {
            Voucher::where('created_by', Auth::user()->creatorId())
                ->where('status', 1)
                ->delete();

            ToastMagic::success('All used access codes have been deleted.');
            return redirect()->route('voucher.index');
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    public function deleteByPackage(string $id)
    {
        if (Auth::user()->can('delete voucher')) {
            Voucher::where('package_id', $id)
                ->where('created_by', Auth::user()->creatorId())
                ->delete();
            ToastMagic::success('All access codes for this package have been deleted.');
            return redirect()->route('voucher.index');
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    /**
     * Resend access code via SMS
     */
    public function resendSMS(Request $request, string $id)
    {
        if (Auth::user()->can('manage voucher')) {
            $request->validate([
                'phone_number' => 'required',
            ]);

            $voucher = Voucher::where('id', $id)
                ->where('created_by', Auth::user()->creatorId())
                ->with('package')
                ->firstOrFail();

            $message = "Your WiFi Access Code for {$voucher->package->name_plan}: {$voucher->code}. Valid for {$voucher->package->validity} {$voucher->package->validity_unit}.";
            
            CustomHelper::sendAutoSMS($request->phone_number, $message, Auth::user()->creatorId());

            ToastMagic::success('Access Code sent via SMS!');
            return redirect()->back();
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }
}