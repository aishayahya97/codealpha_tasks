<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Group;
use App\Models\Page;
use App\Models\User;
use App\Models\Post;
use App\Models\Friend;
use App\Models\GroupMember;
use App\Models\PageLike;
use App\Models\PostMedia;





use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===============================
        // USERS
        // ===============================
        for ($i = 0; $i < 100; $i++) {
            User::create([
                'uuid' => Str::uuid(),
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'username' => fake()->unique()->userName(),
                'gender' => "male",
                'profile' => "profiles/2fMcpEJI6Ybd4DcKZinpOnngxEDmUnGHfzQnJJdY.png",
                'avatar' => "avatars/default.png", // ⭐ ADD THIS
                'email' => fake()->unique()->safeEmail(),
                'mobile' => fake()->phoneNumber(),
                "email_verified_at" => now(),
                "mobile_verified_at" => now(),
                'password' => Hash::make("password"),
            ]);
        }

        // ===============================
        // PAGES
        // ===============================
        for ($i = 0; $i < 100; $i++) {
            Page::create([
                "uuid" => Str::uuid(),
                "user_id" => User::inRandomOrder()->first()->id,
                "icon" => "pages/6Byv86zmAQ0p4rk8rZcImPD3GqPHDWtQldLwjUat.jpg",
                "thumbnail" => "pages/EJx2R6bIGp2eRWzUoZafrTW3xAgdknF78rKB8pHt.png",
                "description" => fake()->sentence(rand(10, 20)),
                "name" => fake()->unique()->userName(),
                "location" => fake()->city(),
                "type" => fake()->word(),
                "members" => rand(200, 10000),
            ]);
        }

        // ===============================
        // GROUPS
        // ===============================
        for ($i = 0; $i < 100; $i++) {
            Group::create([
                "uuid" => Str::uuid(),
                "user_id" => User::inRandomOrder()->first()->id,
                "icon" => "pages/6Byv86zmAQ0p4rk8rZcImPD3GqPHDWtQldLwjUat.jpg",
                "thumbnail" => "pages/EJx2R6bIGp2eRWzUoZafrTW3xAgdknF78rKB8pHt.png",
                "description" => fake()->sentence(rand(10, 20)),
                "name" => fake()->unique()->userName(),
                "location" => fake()->city(),
                "type" => fake()->word(),
                "members" => rand(200, 10000),
            ]);
        }

        // ===============================
        // 📝 POSTS
        // ===============================
        $posts = collect();

        for ($i = 0; $i < 200; $i++) {
            $post = Post::create([
                "uuid" => Str::uuid(),
                "user_id" => User::inRandomOrder()->first()->id,
                "content" => fake()->sentence(rand(10, 25)),
                "likes" => rand(0, 300),
                "comments" => rand(0, 100),
                "status" => "published", // ⭐ IMPORTANT
            ]);

            $posts->push($post);

            // 🖼️ Post Media (images)
            if (rand(0, 1)) {
                PostMedia::create([
                    "post_id" => $post->id,
                    "file_type" => "image",
                    "file" => json_encode([
                        "posts/images/default.jpg"
                    ]),
                    "position" => "general",
                ]);
            }
        }

        

        // ===============================
        // ❤️ PAGE LIKES
        // ===============================
        $users = User::all();
        $pages = Page::all();
        foreach ($users as $user) {
            PageLike::firstOrCreate([
                "user_id" => $user->id,
                "page_id" => $pages->random()->id,
            ]);
        }

        
        // ===============================
        // 👥 GROUP MEMBERS
        // ===============================
        $groups = Group::all();
        $users  = User::all();
        foreach ($users as $user) {
            GroupMember::firstOrCreate([
                "user_id" => $user->id,
                "group_id" => $groups->random()->id,
                "status" => "active",
            ]);
        }

         // ===============================
        // 🤝 FRIENDS
        // ===============================
        for ($i = 0; $i < 100; $i++) {
            $u1 = $users->random();
            $u2 = $users->random();

            if ($u1->id !== $u2->id) {
                Friend::firstOrCreate([
                    "user_id" => $u1->id,
                    "friend_id" => $u2->id,
                    "status" => "accepted",
                    "accepted_at" => now(),
                ]);
            }
        }

        // ===============================
        // CUSTOM USER
        // ===============================
        $user = User::firstOrCreate(
            ['email' => 'tauseedzaman@connectme.com'],
            [
                'uuid' => Str::uuid(),
                'first_name' => "tauseed",
                'last_name' => "zaman",
                'username' => "tauseedzaman",
                'gender' => "male",
                'profile' => "profiles/2fMcpEJI6Ybd4DcKZinpOnngxEDmUnGHfzQnJJdY.png",
                'avatar' => "avatars/default.png", // ⭐ ADD THIS
                'mobile' => "",
                "email_verified_at" => now(),
                "mobile_verified_at" => now(),
                'password' => Hash::make("password"),
            ]
        );

        Page::create([
            "uuid" => Str::uuid(),
            "user_id" => $user->id,
            "icon" => "pages/6Byv86zmAQ0p4rk8rZcImPD3GqPHDWtQldLwjUat.jpg",
            "thumbnail" => "pages/EJx2R6bIGp2eRWzUoZafrTW3xAgdknF78rKB8pHt.png",
            "description" => fake()->sentence(15),
            "name" => 'tauseed.zaman',
            "location" => fake()->city(),
            "type" => fake()->word(),
            "members" => rand(200, 10000),
        ]);

        Group::create([
            "uuid" => Str::uuid(),
            "user_id" => $user->id,
            "icon" => "pages/6Byv86zmAQ0p4rk8rZcImPD3GqPHDWtQldLwjUat.jpg",
            "thumbnail" => "pages/EJx2R6bIGp2eRWzUoZafrTW3xAgdknF78rKB8pHt.png",
            "description" => fake()->sentence(15),
            "name" => fake()->unique()->userName(),
            "location" => fake()->city(),
            "type" => fake()->word(),
            "members" => rand(200, 10000),
        ]);

        // ===============================
        // FAQS
        // ===============================
        for ($i = 0; $i < 100; $i++) {
            Faq::create([
                "question" => fake()->sentence(),
                "answer" => fake()->paragraph(),
            ]);
        }
    }
}