<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaLink;
use Illuminate\Http\Request;

class MediaLinkController extends Controller
{
    public function index()
    {
        $links = MediaLink::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.media.index', compact('links'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:ftp,tv',
            'title' => 'required|string|max:255',
            'url' => 'required|string|max:2048',
            'description' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean',
        ]);

        $data['status'] = $request->boolean('status', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        MediaLink::create($data);

        return back()->with('success', 'Link created successfully.');
    }

    public function update(Request $request, MediaLink $mediaLink)
    {
        $data = $request->validate([
            'type' => 'required|in:ftp,tv',
            'title' => 'required|string|max:255',
            'url' => 'required|string|max:2048',
            'description' => 'nullable|string|max:1000',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|boolean',
        ]);

        $data['status'] = $request->boolean('status', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $mediaLink->update($data);

        return back()->with('success', 'Link updated successfully.');
    }

    public function destroy(MediaLink $mediaLink)
    {
        $mediaLink->delete();

        return back()->with('success', 'Link deleted successfully.');
    }

    public function toggle(MediaLink $mediaLink)
    {
        $mediaLink->update(['status' => !$mediaLink->status]);

        return back()->with('success', 'Link status updated.');
    }
}
