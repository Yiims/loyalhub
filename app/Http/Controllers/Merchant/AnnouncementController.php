<?php
namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Announcement;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    protected $uploadDir = 'uploads/announcements';

    public function index()
    {
        $merchant_id = session('merchant_id') ?: 0;
        $announcements = Announcement::where('merchant_id', $merchant_id)
            ->orderBy('sort_order', 'asc')          
            ->orderByDesc('published_at')          
            ->get();

        return view('merchant.announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('merchant.announcements.create');
    }

    public function store(Request $r)
    {
        $merchant_id = session('merchant_id') ?: 0;

        $r->validate([
            'title' => 'nullable|string|max:200',
            'body' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:4096',
            'action_type' => 'required|in:popup,internal,external',
            'action_value' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'published_at' => 'nullable|date'
        ]);

        $imagePath = null;
        if ($r->hasFile('image')) {
            $file = $r->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            if (!file_exists(public_path($this->uploadDir))) {
                mkdir(public_path($this->uploadDir), 0755, true);
            }
            $file->move(public_path($this->uploadDir), $filename);
            $imagePath = $this->uploadDir . '/' . $filename;
        }

        Announcement::create([
            'merchant_id' => $merchant_id,
            'title' => $r->input('title'),
            'body' => $r->input('body'),
            'image_url' => $imagePath,
            'action_type' => $r->input('action_type'),
            'action_value' => $r->input('action_value'),
            'is_active' => $r->has('is_active') ? (bool)$r->is_active : true,
            'published_at' => $r->filled('published_at') ? Carbon::parse($r->published_at) : now()
        ]);

        return redirect()->route('merchant.announcements.index')->with('success','Post created.');
    }

    public function edit($id)
    {
        $merchant_id = session('merchant_id') ?: 0;
        $announcement = Announcement::where('merchant_id',$merchant_id)->findOrFail($id);
        return view('merchant.announcements.edit', compact('announcement'));
    }

    public function update(Request $r, $id)
    {
        $merchant_id = session('merchant_id') ?: 0;
        $announcement = Announcement::where('merchant_id',$merchant_id)->findOrFail($id);

        $r->validate([
            'title' => 'nullable|string|max:200',
            'body' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:4096',
            'action_type' => 'required|in:popup,internal,external',
            'action_value' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'published_at' => 'nullable|date'
        ]);

        if ($r->hasFile('image')) {
            if ($announcement->image_url && file_exists(public_path($announcement->image_url))) {
                @unlink(public_path($announcement->image_url));
            }
            $file = $r->file('image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            if (!file_exists(public_path($this->uploadDir))) {
                mkdir(public_path($this->uploadDir), 0755, true);
            }
            $file->move(public_path($this->uploadDir), $filename);
            $announcement->image_url = $this->uploadDir . '/' . $filename;
        }

        $announcement->title = $r->input('title');
        $announcement->body = $r->input('body');
        $announcement->action_type = $r->input('action_type');
        $announcement->action_value = $r->input('action_value');
        $announcement->is_active = $r->has('is_active') ? (bool)$r->is_active : true;
        $announcement->published_at = $r->filled('published_at') ? Carbon::parse($r->published_at) : $announcement->published_at;
        $announcement->save();

        return redirect()->route('merchant.announcements.index')->with('success','Post updated.');
    }

    public function destroy($id)
    {
        $merchant_id = session('merchant_id') ?: 0;
        $announcement = Announcement::where('merchant_id',$merchant_id)->findOrFail($id);

        if ($announcement->image_url && file_exists(public_path($announcement->image_url))) {
            @unlink(public_path($announcement->image_url));
        }
        $announcement->delete();
        return redirect()->back()->with('success','Post removed.');
    }
    public function reorder(Request $request)
{
    $merchant_id = session('merchant_id') ?: 0;

    $request->validate([
        'order' => 'required|array',
        'order.*' => 'required|integer|distinct'
    ]);

    $ids = $request->input('order');

    // Optional: verify all ids belong to merchant to avoid abuse
    $countValid = Announcement::where('merchant_id', $merchant_id)->whereIn('id', $ids)->count();
    if ($countValid !== count($ids)) {
        return response()->json(['status'=>'error','message'=>'Invalid announcement IDs.'], 422);
    }

    // wrap in transaction for safety
    DB::transaction(function() use ($ids, $merchant_id) {
        foreach ($ids as $index => $id) {
            Announcement::where('merchant_id',$merchant_id)->where('id',$id)->update(['sort_order' => $index]);
        }
    });

    return response()->json(['status'=>'ok']);
}

}
