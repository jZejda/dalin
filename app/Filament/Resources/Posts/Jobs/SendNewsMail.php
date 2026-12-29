<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Jobs;

use App\Enums\MailNotificationSection;
use App\Mail\NewPost;
use App\Models\Post;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\Mail\NotificationRecipients;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewsMail
{
    private Post $post;
    private string $subject;
    private int $selection;

    public function __construct(Post $post, string $subject, int $selection)
    {
        $this->post = $post;
        $this->subject = $subject;
        $this->selection = $selection;
    }

    public function send(): void
    {
        if ($this->selection === 1) {
            $userWithPrivateNotes = UserSetting::query()
                ->select('user_id')
                ->whereJsonContains('options->news', '1')
                ->get();

            $users = User::query()
                ->with('mailSetting')
                ->wherein('id', $userWithPrivateNotes->pluck('user_id')->toArray())
                ->where('active', '=', 1)
                ->get();
        } else {
            $users = User::query()
                ->with('mailSetting')
                ->where('active', '=', 1)
                ->get();
        }

        $notificationRecipients = new NotificationRecipients();

        /** @var User[] $users */
        foreach ($users as $user) {
            foreach ($notificationRecipients->claim($user, MailNotificationSection::News, (string) $this->post->id) as $recipient) {
                Mail::to($recipient)->queue(new NewPost($this->post, $this->subject));
            }

            Log::channel('site')->info('E-mail Novinka notifikace pro uzivatele ' . $user->name);
        }

        // Keeps the post out of the daily digest; updated_at stays, the content did not change
        Post::withoutTimestamps(fn (): bool => $this->post->forceFill(['news_mailed_at' => now()])->save());
    }
}
