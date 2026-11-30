<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Post;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Boot the authentication services for the application.
     *
     * @return void
     */
    public function boot()
    {
        // Here you may define how you wish users to be authenticated for your Lumen
        // application. The callback which receives the incoming request instance
        // should return either a User instance or null. You're free to obtain
        // the User instance via an API token or any other method necessary.

        // Read All Posts (Admin & Editor)
        Gate::define('read-post', function ($user) {
            return $user->role === 'editor' || $user->role === 'admin';
        });

        // Tantangan #1: Create Post (Admin & Editor)
        Gate::define('create-post', function ($user) {
            return $user->role === 'editor' || $user->role === 'admin';
        });

        // Tantangan #2: Read Detail Post (Admin semua, Editor milik sendiri)
        Gate::define('read-detail-post', function ($user, $post) {
            if ($user->role === 'admin') {
                return true;
            } elseif ($user->role === 'editor') {
                return $post->user_id == $user->id;
            }
            return false;
        });

        // Update Post (Admin semua, Editor milik sendiri)
        Gate::define('update-post', function ($user, $post) {
            if ($user->role === 'admin') {
                return true;
            } elseif ($user->role === 'editor') {
                return $post->user_id == $user->id;
            }
            return false;
        });

        // Tantangan #3: Delete Post (Admin semua, Editor milik sendiri)
        Gate::define('delete-post', function ($user, $post) {
            if ($user->role === 'admin') {
                return true;
            } elseif ($user->role === 'editor') {
                return $post->user_id == $user->id;
            }
            return false;
        });

        // Authentication fallback
        $this->app['auth']->viaRequest('api', function ($request) {
            if ($request->input('api_token')) {
                return User::where('api_token', $request->input('api_token'))->first();
            }
        });
    }
}
