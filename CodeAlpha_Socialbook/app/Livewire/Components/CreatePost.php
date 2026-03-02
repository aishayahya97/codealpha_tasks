<?php

namespace App\Livewire\Components;

use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Str;

class CreatePost extends Component
{
    use WithFileUploads;

    public $content;
    public $images;
    public $video;
    public $type;
    public $iid;
    public $message; // <-- for success/error messages

    public function mount($type = "Normal", $id = null)
    {
        $this->type = $type;
        $this->iid = $id;
    }

    public function render()
    {
        return view('livewire.components.create-post');
    }

    public function createpost()
    {
        $this->validate([
            "content" => "required|string",
        ]);

        DB::beginTransaction();

        try {
            // Create post
            $post = Post::create([
                "uuid" => Str::uuid(),
                "user_id" => auth()->id(),
                "is_group_post" => $this->type === "group" ? 1 : 0,
                "is_page_post" => $this->type === "page" ? 1 : 0,
                "group_id" => $this->type === "group" ? $this->iid : null,
                "page_id" => $this->type === "page" ? $this->iid : null,
                "content" => $this->content,
                "status" => "pending",
            ]);

            // Upload images
            if ($this->images) {
                $images = [];
                foreach ($this->images as $image) {
                    $images[] = $image->store("posts/images", "public");
                }
                PostMedia::create([
                    "post_id" => $post->id,
                    "file_type" => "image",
                    "file" => json_encode($images),
                    "position" => "general",
                ]);
            }

            // Upload video
            if ($this->video) {
                $video_file = $this->video->store("posts/video", "public");
                PostMedia::create([
                    "post_id" => $post->id,
                    "file_type" => "video",
                    "file" => $video_file,
                    "position" => "general",
                ]);
            }

            DB::commit();

            // Clear form
            $this->content = null;
            $this->images = null;
            $this->video = null;

            // Set message for Blade
            $this->message = "Your post will be published shortly.";

        } catch (\Throwable $th) {
            DB::rollBack();
            $this->message = "Something went wrong. Please try again.";
        }
    }
}