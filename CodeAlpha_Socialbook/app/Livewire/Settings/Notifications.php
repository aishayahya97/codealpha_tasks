<?php

namespace App\Livewire\Settings;

use App\Models\Notification;
use Livewire\Component;

class Notifications extends Component
{
    public $paginate_no = 9;

    public $listeners = [
        "load-more" => 'LoadMore'
    ];

    public function LoadMore()
    {
        $this->paginate_no = $this->paginate_no + 3;
    }

    public function readall()
    {
        $data = Notification::where([
            "user_id" => auth()->id(),
            "read_at" => null
        ])->get();

        foreach ($data as $item) {
            $item->read_at = now();
            $item->save();
        }
    }

    public function clear()
    {
        Notification::where([
            "user_id" => auth()->id()
        ])->delete();
    }

    public function render()
    {
        return view('livewire.settings.notifications', [
            "notifications" => Notification::where("user_id", auth()->id())
                ->latest()
                ->paginate($this->paginate_no)
        ])->extends("layouts.app");
    }
}