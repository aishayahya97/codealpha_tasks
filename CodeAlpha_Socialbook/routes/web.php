<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\Components\CreatePage;
use App\Livewire\CreateGroup;
use App\Livewire\Group;
use App\Livewire\Groups;
use App\Livewire\Home;
use App\Livewire\Page;
use App\Livewire\Pages;
use App\Livewire\Peoples;
use App\Livewire\Profile;
use App\Livewire\Search;
use App\Livewire\Settings\AccountInformaiton;
use App\Livewire\Settings\Help;
use App\Livewire\Settings\Notifications;
use App\Livewire\Settings\PasswordUpdate;
use App\Livewire\Settings\SavedPosts;
use App\Livewire\Settings\Setting;
use App\Livewire\Settings\Socials;
use App\Livewire\SinglePost;
use App\Livewire\Test;
// use App\Http\Livewire\Socials;
use App\Livewire\User;
use App\Livewire\VideoPosts;
use App\Models\Post;
use App\Models\Social;
use App\Models\User as ModelsUser;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Route;





Route::middleware(["auth", "verified"])->group(function () {
    Route::get('/', Home::class)->name("home");
    Route::get('/videos', VideoPosts::class)->name("videos");
    Route::get('/pages', Pages::class)->name("pages");
    Route::get('/search', Search::class)->name("search");
    Route::get('/pages/{uuid}', Page::class)->name("page");
    Route::get('/page/create', CreatePage::class)->name("create-page");

    Route::get('/groups', Groups::class)->name("groups");
    Route::get('/groups/{uuid}', Group::class)->name("group");
    Route::get('/group/create', CreateGroup::class)->name("create-group");

    // Route::get('/profile/', Profile::class)->name("profile");
    Route::get('/user/{uuid}', User::class)->name("user");

    Route::get('/test', function () {
    return '<h1>LIVEWIRE TEST OK</h1>';
});

    // users settings
    Route::prefix('user-profille')->group(function () {
        Route::get('/', Setting::class)->name("settings");
        Route::get('/settings', AccountInformaiton::class)->name("settings.account_information");
        Route::get('/saved-items', SavedPosts::class)->name("settings.saved_posts");
        Route::get('/socials', Socials::class)->name("settings.socials");
        Route::get('/reset-password', PasswordUpdate::class)->name("settings.password_update");
        Route::get('/notifcation', Notifications::class)->name("settings.notifications");
        Route::get('/help', Help::class)->name("settings.help");
    });

    Route::get('/explore', Peoples::class)->name("explore");
    Route::get('/post/{useruuid}/{postuuid}', SinglePost::class)->name("single-post");
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
