<?php

namespace App\Livewire;

use App\Models\Comment;
use App\Models\Friend;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Like;
use App\Models\Notification;
use App\Models\Page;
use App\Models\PageLike;
use App\Models\Post;
use App\Models\SavedPost;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Home extends Component
{
    public $paginate_no = 9;
    public $comment;
    public $hide_user_list = [];

    public $listeners = [
        "load-more" => 'LoadMore'
    ];

    public function LoadMore()
    {
        $this->paginate_no += 3;
    }

    // ✅ COMMENT
    public function saveComment($post_id)
    {
        $this->validate([
            "comment" => "required|string"
        ]);

        DB::beginTransaction();
        try {
            Comment::firstOrCreate([
                "post_id" => $post_id,
                "comment" => $this->comment,
                "user_id" => auth()->id()
            ]);

            $post = Post::findOrFail($post_id);
            $post->comments += 1;
            $post->save();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        $this->reset('comment');
    }

    // ✅ LIKE
    public function like($id)
    {
        DB::beginTransaction();
        try {
            Like::firstOrCreate([
                "post_id" => $id,
                "user_id" => auth()->id()
            ]);

            $post = Post::findOrFail($id);
            $post->likes += 1;
            $post->save();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function dislike($id)
    {
        DB::beginTransaction();
        try {
            $like = Like::where([
                "post_id" => $id,
                "user_id" => auth()->id()
            ])->first();

            if ($like) {
                $like->delete();
            }

            $post = Post::findOrFail($id);
            $post->likes -= 1;
            $post->save();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    // ✅ ACCEPT FRIEND
    public function acceptfriend($id)
    {
        $user = User::find($id);

        DB::beginTransaction();
        try {
            $req = Friend::where([
                "user_id" => $id,
                "friend_id" => auth()->id(),
                "status" => "pending"
            ])->first();

            if ($req) {
                $req->status = "accepted";
                $req->accepted_at = now();
                $req->save();
            }

            Notification::create([
                "type" => "friend_accepted",
                "user_id" => $user->id,
                "message" => auth()->user()->username . " accepted your friend request",
                "url" => "#",
            ]);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        session()->flash('success', 'Friend request accepted');
    }

    // ✅ REJECT FRIEND
    public function rejectfriend($id)
    {
        $user = User::find($id);

        DB::beginTransaction();
        try {
            $req = Friend::where([
                "user_id" => $id,
                "friend_id" => auth()->id(),
            ])->first();

            if ($req) {
                $req->status = "rejected";
                $req->save();
            }

            Notification::create([
                "type" => "friend_rejected",
                "user_id" => $user->id,
                "message" => auth()->user()->username . " rejected your friend request",
                "url" => "#",
            ]);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        session()->flash('success', 'Friend request rejected');
    }

    // ✅ FOLLOW PAGE
    public function follow($id)
    {
        $page = Page::findOrFail($id);

        DB::beginTransaction();
        try {
            PageLike::create([
                "user_id" => auth()->id(),
                "page_id" => $page->id
            ]);

            $page->members += 1;
            $page->save();

            Notification::create([
                "type" => "page_liked",
                "user_id" => $page->user_id,
                "message" => auth()->user()->username . " followed your page " . $page->name,
                "url" => "#",
            ]);

            DB::commit();

            session()->flash('success', 'You followed ' . $page->name);

            return redirect()->route("page", $page->uuid);

        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    // ✅ JOIN GROUP
    public function join($id)
    {
        $group = Group::findOrFail($id);

        DB::beginTransaction();
        try {
            GroupMember::create([
                "user_id" => auth()->id(),
                "group_id" => $group->id
            ]);

            $group->members += 1;
            $group->save();

            Notification::create([
                "type" => "page_liked",
                "user_id" => $group->user_id,
                "message" => auth()->user()->username . " joined your group " . $group->name,
                "url" => "#",
            ]);

            DB::commit();

            session()->flash('success', 'You joined ' . $group->name);

        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    // ✅ SAVE POST
    public function save($post_id)
    {
        SavedPost::firstOrCreate([
            "user_id" => auth()->id(),
            "post_id" => $post_id
        ]);

        session()->flash('success', 'Item Saved');
    }

    // ✅ HIDE
    public function hide_all_from($type, $id)
    {
        if ($type == "user") {
            $friendship = Friend::where("user_id", $id)
                ->orWhere("friend_id", $id)
                ->first();

            if ($friendship) {
                $friendship->status = "rejected";
                $friendship->save();
            } else {
                $this->hide_user_list[] = $id;
            }
        }

        session()->flash('success', "Hide all from $type successfully.");
    }

    // ✅ RENDER
    public function render()
    {
        $my_pages = PageLike::where("user_id", auth()->id())->pluck("page_id");
        $my_groups = GroupMember::where("user_id", auth()->id())->pluck("group_id");
        $friend_ids = Friend::where("user_id", auth()->id())->pluck("friend_id");

        $posts = Post::where("status", "published")
            ->latest()
            ->paginate($this->paginate_no);

        return view('livewire.home', [
            'posts' => $posts,
            'friend_requests' => Friend::where([
                "friend_id" => auth()->id(),
                "status" => "pending"
            ])->with("user")->latest()->take(5)->get(),
            'suggested_friends' => User::whereNotIn("id", $friend_ids)->inRandomOrder()->take(3)->get(),
            "suggested_pages" => Page::whereNotIn("id", $my_pages)->inRandomOrder()->take(3)->get(),
            "suggested_groups" => Group::whereNotIn("id", $my_groups)->inRandomOrder()->take(2)->get()
        ])->extends("layouts.app");
    }
}