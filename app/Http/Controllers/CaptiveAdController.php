<?php

namespace App\Http\Controllers;

use App\Models\CaptiveAd;
use App\Models\Router;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class CaptiveAdController extends Controller
{
    public function index()
    {
        $ads = CaptiveAd::where('created_by', Auth::user()->creatorId())
            ->orderBy('display_order')
            ->orderBy('created_at', 'desc')
            ->get();
        
        $routers = Router::where('created_by', Auth::user()->creatorId())->get();
        
        return view('captive-ads.index', compact('ads', 'routers'));
    }

    public function store(Request $request)
    {
        // Log incoming request for debugging
        Log::info('Captive Ad Store Request:', $request->all());
        
        $rules = [
            'type' => 'required|in:video,banner,alert,text',
            'title' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'routers' => 'nullable|array',
            'routers.*' => 'exists:routers,id',
        ];
        
        // Add conditional validation based on type
        $type = $request->input('type');
        
        if (in_array($type, ['banner', 'video'])) {
            $rules['media'] = 'required|file|mimes:jpg,jpeg,png,gif,mp4,webm|max:20480';
        }
        
        if (in_array($type, ['alert', 'text'])) {
            $rules['content'] = 'required|string|max:1000';
        }
        
        if ($type === 'alert') {
            $rules['alert_type'] = 'required|in:info,warning,success,danger';
        }

        $validated = $request->validate($rules, [
            'type.required' => 'Please select an ad type.',
            'type.in' => 'Invalid ad type selected.',
            'media.required' => 'Please upload an image or video file.',
            'media.mimes' => 'File must be an image (JPG, PNG, GIF) or video (MP4, WebM).',
            'media.max' => 'File size must not exceed 20MB.',
            'content.required' => 'Please enter the content/message.',
            'alert_type.required' => 'Please select an alert style.',
            'end_date.after_or_equal' => 'End date must be after start date.',
        ]);

        $ad = new CaptiveAd();
        $ad->title = $request->title;
        $ad->type = $request->type;
        $ad->content = $request->content;
        $ad->alert_type = $request->alert_type ?? 'info';
        $ad->start_date = $request->start_date;
        $ad->end_date = $request->end_date;
        $ad->display_order = $request->display_order ?? 0;
        $ad->is_active = $request->has('is_active');
        $ad->created_by = Auth::user()->creatorId();

        // Handle media upload
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $path = $file->storeAs('captive-ads/' . Auth::user()->creatorId(), $filename, 'public');
            $ad->media_url = Storage::url($path);
        }

        $ad->save();

        // Attach routers
        if ($request->has('routers') && is_array($request->routers)) {
            $ad->routers()->sync($request->routers);
        }

        ToastMagic::success('Advertisement created successfully.');
        return redirect()->route('captive-ads.index');
    }

    public function update(Request $request, CaptiveAd $captiveAd)
    {
        if ($captiveAd->created_by !== Auth::user()->creatorId()) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        Log::info('Captive Ad Update Request:', $request->all());

        $rules = [
            'type' => 'required|in:video,banner,alert,text',
            'title' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'routers' => 'nullable|array',
            'routers.*' => 'exists:routers,id',
        ];
        
        $type = $request->input('type');
        
        // Media is only required if type changed to banner/video and no existing media
        if (in_array($type, ['banner', 'video'])) {
            if (!$captiveAd->media_url || $captiveAd->type !== $type) {
                $rules['media'] = 'required_without:existing_media|file|mimes:jpg,jpeg,png,gif,mp4,webm|max:20480';
            } else {
                $rules['media'] = 'nullable|file|mimes:jpg,jpeg,png,gif,mp4,webm|max:20480';
            }
        }
        
        if (in_array($type, ['alert', 'text'])) {
            $rules['content'] = 'required|string|max:1000';
        }
        
        if ($type === 'alert') {
            $rules['alert_type'] = 'required|in:info,warning,success,danger';
        }

        $validated = $request->validate($rules);

        $captiveAd->title = $request->title;
        $captiveAd->type = $request->type;
        $captiveAd->content = $request->content;
        $captiveAd->alert_type = $request->alert_type ?? 'info';
        $captiveAd->start_date = $request->start_date ?: null;
        $captiveAd->end_date = $request->end_date ?: null;
        $captiveAd->display_order = $request->display_order ?? 0;
        $captiveAd->is_active = $request->has('is_active');

        // Handle media upload
        if ($request->hasFile('media')) {
            // Delete old media
            if ($captiveAd->media_url) {
                $oldPath = str_replace('/storage/', '', $captiveAd->media_url);
                Storage::disk('public')->delete($oldPath);
            }
            
            $file = $request->file('media');
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $path = $file->storeAs('captive-ads/' . Auth::user()->creatorId(), $filename, 'public');
            $captiveAd->media_url = Storage::url($path);
        }

        // Clear media if type changed to non-media type
        if (in_array($request->type, ['alert', 'text']) && $captiveAd->media_url) {
            $oldPath = str_replace('/storage/', '', $captiveAd->media_url);
            Storage::disk('public')->delete($oldPath);
            $captiveAd->media_url = null;
        }

        $captiveAd->save();

        // Sync routers
        $captiveAd->routers()->sync($request->routers ?? []);

        ToastMagic::success('Advertisement updated successfully.');
        return redirect()->route('captive-ads.index');
    }

    public function destroy(CaptiveAd $captiveAd)
    {
        if ($captiveAd->created_by !== Auth::user()->creatorId()) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        // Delete media file
        if ($captiveAd->media_url) {
            $path = str_replace('/storage/', '', $captiveAd->media_url);
            Storage::disk('public')->delete($path);
        }

        $captiveAd->routers()->detach();
        $captiveAd->delete();

        ToastMagic::success('Advertisement deleted successfully.');
        return redirect()->route('captive-ads.index');
    }

    public function toggleStatus(CaptiveAd $captiveAd)
    {
        if ($captiveAd->created_by !== Auth::user()->creatorId()) {
            return response()->json(['success' => false, 'error' => 'Permission denied'], 403);
        }

        $captiveAd->is_active = !$captiveAd->is_active;
        $captiveAd->save();

        return response()->json([
            'success' => true,
            'is_active' => $captiveAd->is_active,
            'message' => $captiveAd->is_active ? 'Ad activated' : 'Ad deactivated'
        ]);
    }
}