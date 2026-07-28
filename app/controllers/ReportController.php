<?php
/**
 * ReportController — گزارش محتوا توسط کاربران (شوکیس/کامنت). صف در پنل ادمین.
 */
final class ReportController extends CommunityBaseController
{
    public function submit(): void
    {
        $this->requirePost();
        $me = Auth::id();
        if (!$me) {
            redirect('/login');
        }

        $targetType = post('target_type') === 'comment' ? 'comment' : 'post';
        $targetId   = (int) post('target_id', 0);
        $reason     = (string) post('reason', 'other');
        if (!array_key_exists($reason, Report::REASONS)) {
            $reason = 'other';
        }
        $note = trim((string) post('note', ''));
        $note = $note !== '' ? mb_substr($note, 0, 500) : null;

        // اعتبار هدف
        $backSlug = null;
        if ($targetType === 'post') {
            $post = Showcase::find($targetId);
            if (!$post || $post['type'] !== 'showcase') {
                abort(404);
            }
            $backSlug = $post['slug'];
        } else {
            $c = Comment::findById($targetId);
            if (!$c) {
                abort(404);
            }
            $post = Showcase::find((int) $c['target_id']);
            $backSlug = $post['slug'] ?? null;
        }

        if (!RateLimiter::attempt('report')) {
            flash('error', 'تعداد گزارش‌ها زیاد است. کمی بعد تلاش کنید.');
            redirect($backSlug ? '/s/' . $backSlug : '/community');
        }

        if (Report::alreadyReported($me, $targetType, $targetId)) {
            flash('community_ok', 'این مورد قبلاً توسط شما گزارش شده و در حال بررسی است.');
            redirect($backSlug ? '/s/' . $backSlug : '/community');
        }

        Report::add($me, $targetType, $targetId, $reason, $note);
        flash('community_ok', 'گزارش شما ثبت شد و توسط تیم بررسی می‌شود. ممنون!');
        redirect($backSlug ? '/s/' . $backSlug : '/community');
    }
}
