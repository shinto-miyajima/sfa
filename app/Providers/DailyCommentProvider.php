<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use App\Models\Comment;

class DailyCommentProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        view()->composer('*', function ($view) {
            $user_id = Auth::id();
        
            $unread_comment = Comment::whereHas('daily', function ($query) use ($user_id) {
                    $query->where('user_id', $user_id);
                })
                ->where('user_id', '!=', $user_id)
                ->where(function ($query) use ($user_id) {
                    $query->whereNull('reply_to_id')
                        ->orWhere('reply_to_user', $user_id);
                })
                ->whereNull('read')
                ->exists();
        
            $view->with('unread_comment', $unread_comment);
        });

        view()->composer('*', function ($view) {
            $user_id = Auth::id();

            $unread_reply = Comment::whereHas('daily', function ($query) use ($user_id) {
                    $query->where('user_id', '!=', $user_id);
                })
                ->where('user_id', '!=', $user_id)
                ->where('reply_to_user', $user_id)
                ->whereNull('read')
                ->exists();

            $view->with('unread_reply', $unread_reply);
        });
    }
}
