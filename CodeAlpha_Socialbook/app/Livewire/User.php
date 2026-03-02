<?php

namespace App\Livewire;

use App\Models\Comment;
use App\Models\Friend;
use App\Models\Like;
use App\Models\Notification;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User as ModelsUser;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class User extends Component
{
    public $uuid;
    public $loader;

    public $paginate_no = 20;
    public $comment;

    public $listeners = [
        "load-more" => 'LoadMore'
    ];

    public function LoadMore()
    {
        $this->paginate_no += 3;
    }

    // ✅ ADD FRIEND
    public function addfriend($id)
    {
        $user = ModelsUser::where("uuid", $id)->first();

        DB::beginTransaction();
        try {
            Friend::create([
                "user_id" => auth()->id(),
                "friend_id" => $user->id,
            ]);

            Notification::create([
                "type" => "friend_request",
                "user_id" => $user->id,
                "message" => auth()->user()->username . " send you friend request",
                "url" => "#",
            ]);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        // ✅ REPLACEMENT
        session()->flash('success', 'Friend request sent to ' . $user->username);
    }

    // ✅ REMOVE FRIEND (FIXED)
    public function removefriend($id)
    {
        DB::beginTransaction();
        try {
            $req = Friend::findOrFail($id);

            $temp = $req->user_id == auth()->id()
                ? $req->friend_id
                : $req->user_id;

            // ❗❗ IMPORTANT — missing delete fixed
            $req->delete();

            Notification::create([
                "type" => "friend_request",
                "user_id" => $temp,
                "message" => auth()->user()->username . " canceled friend request",
                "url" => "#",
            ]);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        session()->flash(
            'success',
            'Friend request canceled from ' . ModelsUser::find($temp)->username
        );
    }

    public function toggle()
    {
        $this->loader = !$this->loader;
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

        unset($this->comment);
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

    // ✅ DISLIKE (null safe)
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

                $post = Post::findOrFail($id);
                $post->likes -= 1;
                $post->save();
            }

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function mount($uuid)
    {
        $this->uuid = $uuid;
        $this->loader = 1;
    }

    public function render()
    {
        $user = ModelsUser::where("uuid", $this->uuid)->firstOrFail();

        $posts_ids = Post::where([
            "user_id" => $user->id,
            "status" => "published"
        ])->pluck("id");

        if ($this->loader == 1) {
            $posts = Post::where("user_id", $user->id)->get();

            $post_media = PostMedia::whereIn("post_id", $posts_ids)
                ->where("file_type", "image")
                ->get();

            return view('livewire.user', [
                "user" => $user,
                "posts" => $posts,
                "post_media" => $post_media
            ])->extends("layouts.app");
        } else {
            $posts_media = PostMedia::whereIn("post_id", $posts_ids)->pluck("post_id");

            return view('livewire.user-media', [
                "user" => $user,
                "posts" => Post::whereIn("id", $posts_media)->get(),
            ])->extends("layouts.app");
        }
    }
}