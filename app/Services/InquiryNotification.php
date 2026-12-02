<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\User;
use App\Support\SiteProfile;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class InquiryNotification
{
    public function send(int $id, ?User $actor = null): string
    {
        [$inquiry, $attempt] = DB::transaction(function () use ($id, $actor): array {
            $inquiry = Inquiry::query()->lockForUpdate()->findOrFail($id);

            if ($actor) {
                Gate::forUser($actor)->authorize('retryNotification', $inquiry);
            }

            $eligible = $actor ? $inquiry->canRetryNotification() : $inquiry->notification_status === 'pending';
            if (! $eligible) {
                return [$inquiry, null];
            }

            $attempt = $inquiry->notification_attempts + 1;
            $inquiry->forceFill([
                'notification_status' => 'sending',
                'notification_attempts' => $attempt,
                'notification_started_at' => now(),
                'notification_last_error' => null,
            ])->save();

            return [$inquiry, $attempt];
        }, 3);

        if ($attempt === null) {
            return $inquiry->notification_status;
        }

        $sent = false;
        $error = 'Không gửi được thông báo.';
        try {
            $to = app(SiteProfile::class)->notificationRecipient();
            if ($to === null) {
                $error = 'Chưa cấu hình địa chỉ nhận thông báo hợp lệ.';
                throw new RuntimeException($error);
            }

            $code = $inquiry->code();
            $url = rtrim(config('app.url'), '/').route('staff.inquiries.show', $inquiry, absolute: false);
            $sent = Mail::raw("$code\n$url", fn (Message $message) => $message->to($to)->subject("Yêu cầu $code")) !== null;
        } catch (Throwable) {
            // The transport error may contain addresses or credentials.
        }

        $updated = Inquiry::query()->whereKey($id)->where('notification_status', 'sending')
            ->where('notification_attempts', $attempt)->update([
                'notification_status' => $sent ? 'sent' : 'failed',
                'notification_sent_at' => $sent ? now() : null,
                'notification_last_error' => $sent ? null : $error,
            ]);

        return $updated ? ($sent ? 'sent' : 'failed') : Inquiry::findOrFail($id)->notification_status;
    }
}
