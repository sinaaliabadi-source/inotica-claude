<?php
/**
 * InteractionController — تعاملات کامیونیتی: آپ‌ووت، بوکمارک، کامنت.
 * همه POST + CSRF. تعاملات polymorphic روی هدف 'post' (شوکیس) هستند.
 */
final class InteractionController extends CommunityBaseController
{
    private const UPVOTE_HOURLY  = 60;   // ۶۰ آپ‌ووت در ساعت
    private const COMMENT_HOURLY = 20;   // ۲۰ کامنت در ساعت

    /* -------- آپ‌ووت -------- */
    public function upvote(array $params): void
    {
        $this->requirePost();
        $me = Auth::id();
        if (!$me) {
            redirect('/login');
        }
        $s = $this->publishedBySlug((string) ($params['slug'] ?? ''));
        $postId = (int) $s['id'];

        $since = gmdate('Y-m-d H:i:s', time() - 3600);
        if (Upvote::countByUserSince($me, $since) >= self::UPVOTE_HOURLY || !RateLimiter::attempt('upvote')) {
            flash('error', 'تعداد آپ‌ووت‌های شما در این ساعت زیاد بوده است.');
            $this->back($s);
        }

        $res = Upvote::toggle($me, Showcase::TARGET, $postId);
        if ($res['created']) {
            Notification::push((int) $s['user_id'], $me, Notification::TYPE_UPVOTE, Showcase::TARGET, $postId, $s['title']);
        }
        $this->back($s);
    }

    /* -------- بوکمارک -------- */
    public function bookmark(array $params): void
    {
        $this->requirePost();
        $me = Auth::id();
        if (!$me) {
            redirect('/login');
        }
        $s = $this->publishedBySlug((string) ($params['slug'] ?? ''));
        Bookmark::toggle($me, Showcase::TARGET, (int) $s['id']);
        $this->back($s);
    }

    /* -------- کامنت -------- */
    public function comment(array $params): void
    {
        $this->requirePost();
        $this->requireVerified();
        $me = (int) Auth::id();
        $s = $this->publishedBySlug((string) ($params['slug'] ?? ''));
        $postId = (int) $s['id'];

        $body = trim((string) post('body', ''));
        if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) {
            flash('error', 'متن کامنت باید بین ۲ تا ۲۰۰۰ نویسه باشد.');
            $this->back($s, '#comments');
        }

        $since = gmdate('Y-m-d H:i:s', time() - 3600);
        if (Comment::countLiveFor($me, $since) >= self::COMMENT_HOURLY || !RateLimiter::attempt('comment')) {
            flash('error', 'تعداد کامنت‌های شما در این ساعت زیاد بوده است.');
            $this->back($s, '#comments');
        }

        // ترد یک‌سطحی: اگر parent خودش reply بود، به ریشه‌اش می‌چسبانیم
        $parentId = null;
        $parent   = null;
        $rawParent = (int) post('parent_id', 0);
        if ($rawParent > 0) {
            $parent = Comment::findById($rawParent);
            if ($parent && (int) $parent['target_id'] === $postId && $parent['target_type'] === Showcase::TARGET) {
                $parentId = $parent['parent_id'] !== null ? (int) $parent['parent_id'] : (int) $parent['id'];
                // نویسندهٔ کامنتی که مستقیماً به آن پاسخ داده می‌شود
                $parent = Comment::findById($rawParent);
            } else {
                $parent = null;
            }
        }

        $commentId = Comment::add($me, Showcase::TARGET, $postId, $parentId, $body);

        // اعلان‌ها
        if ($parent && (int) $parent['user_id'] !== $me) {
            Notification::push((int) $parent['user_id'], $me, Notification::TYPE_REPLY, Showcase::TARGET, $postId, $s['title']);
        } elseif (!$parentId) {
            Notification::push((int) $s['user_id'], $me, Notification::TYPE_COMMENT, Showcase::TARGET, $postId, $s['title']);
        }

        flash('community_ok', 'کامنت شما ثبت شد.');
        $this->back($s, '#comments');
    }

    public function deleteComment(array $params): void
    {
        $this->requirePost();
        $me = Auth::id();
        if (!$me) {
            redirect('/login');
        }
        $id = (int) ($params['id'] ?? 0);
        $c  = Comment::findById($id);
        Comment::softDelete($id, (int) $me);

        // بازگشت به صفحهٔ شوکیس مربوطه
        if ($c && $c['target_type'] === Showcase::TARGET) {
            $post = Showcase::find((int) $c['target_id']);
            if ($post) {
                redirect('/s/' . $post['slug'] . '#comments');
            }
        }
        redirect('/community');
    }

    /* -------- کمکی -------- */
    private function publishedBySlug(string $slug): array
    {
        $s = Showcase::findPublishedBySlug($slug);
        if (!$s || $s['status'] !== 'published') {
            abort(404);
        }
        return $s;
    }

    /** بازگشت امن به مسیر ارجاع‌شده (فقط داخلی) یا صفحهٔ شوکیس */
    private function back(array $s, string $anchor = ''): void
    {
        $return = (string) post('return', '');
        if ($return !== '' && str_starts_with($return, '/') && !str_starts_with($return, '//')) {
            redirect($return . $anchor);
        }
        redirect('/s/' . $s['slug'] . $anchor);
    }
}
