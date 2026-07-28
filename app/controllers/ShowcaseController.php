<?php
/**
 * ShowcaseController — قلب کامیونیتی: ساخت/ویرایش/نمایش شوکیس و مدیریت مدیا.
 * مسیر عمومی نمایش: /s/{slug}
 */
final class ShowcaseController extends CommunityBaseController
{
    private const DAILY_LIMIT = 3;   // حداکثر ۳ شوکیس در روز

    /* -------- نمایش عمومی /s/{slug} -------- */
    public function show(array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $s = Showcase::findPublishedBySlug($slug);
        if (!$s) {
            abort(404);
        }
        $postId  = (int) $s['id'];
        $viewerId = Auth::id();

        // پیش‌نویس فقط برای صاحب اثر
        if ($s['status'] !== 'published' && (int) $s['user_id'] !== ($viewerId ?? 0)) {
            abort(404);
        }

        Showcase::incrementViews($postId);

        $this->view('showcase/show', [
            'title'           => $s['title'],
            'nav_active'      => 'community',
            'metaDescription' => $s['tagline'] ?? '',
            's'               => $s,
            'bodyHtml'        => Markdown::render((string) $s['body']),
            'tools'           => Tool::forPost($postId),
            'media'           => Showcase::media($postId),
            'comments'        => Comment::threadFor(Showcase::TARGET, $postId),
            'commentCount'    => (int) $s['comments_count'],
            'hasUpvoted'      => $viewerId ? Upvote::has($viewerId, Showcase::TARGET, $postId) : false,
            'hasBookmarked'   => $viewerId ? Bookmark::has($viewerId, Showcase::TARGET, $postId) : false,
            'isOwner'         => (int) $s['user_id'] === ($viewerId ?? 0),
            'viewerId'        => $viewerId,
        ]);
    }

    /* -------- ساخت -------- */
    public function create(): void
    {
        $this->requireVerified();
        $this->requireUsername();
        $this->view('showcase/form', [
            'title'      => 'ثبت شوکیس تازه — اینوتیکا',
            'nav_active' => 'community',
            'mode'       => 'create',
            's'          => null,
            'allTools'   => Tool::allSorted(),
            'usedTools'  => [],
            'media'      => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        $this->requireVerified();
        $user = $this->requireUsername();
        $uid  = (int) $user['id'];

        // rate-limit: ۳ شوکیس در روز (per-user) + گارد IP
        $since = gmdate('Y-m-d H:i:s', time() - 86400);
        if (Showcase::countByUserSince($uid, $since) >= self::DAILY_LIMIT || !RateLimiter::attempt('showcase_create')) {
            flash('error', 'به سقف ثبت شوکیس در روز رسیده‌اید. فردا دوباره تلاش کنید.');
            redirect('/s/create');
        }

        [$data, $error] = $this->validate();
        if ($error !== null) {
            set_old($_POST);
            flash('error', $error);
            redirect('/s/create');
        }

        // کاور اجباری
        if (empty($_FILES['cover']['name'])) {
            set_old($_POST);
            flash('error', 'تصویر کاور اجباری است.');
            redirect('/s/create');
        }

        try {
            $cover = MediaUploader::saveImage($_FILES['cover'], MediaUploader::COVER_MAX_BYTES, true);
        } catch (\RuntimeException $e) {
            set_old($_POST);
            flash('error', $e->getMessage());
            redirect('/s/create');
        }

        $data['slug']        = Showcase::uniqueSlug($data['title']);
        $data['cover_image'] = $cover['path'];

        Database::beginTransaction();
        try {
            $id = Showcase::create($uid, $data);
            Tool::syncForPost($id, (array) post('tools', []));

            // گالری اسکرین‌شات (تا ۵ عدد)
            $gallery = MediaUploader::saveGallery('screenshots', 5);
            $sort = 0;
            foreach ($gallery as $g) {
                Showcase::addMedia($id, $g['path'], $g['thumb_path'], $sort++);
            }

            if ($data['status'] === 'published') {
                User::incr($uid, 'showcases_count', 1);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            MediaUploader::delete($cover['path']);
            MediaUploader::delete($cover['thumb_path'] ?? null);
            error_log('[showcase.store] ' . $e->getMessage());
            flash('error', 'خطا در ثبت شوکیس. دوباره تلاش کنید.');
            redirect('/s/create');
        }

        clear_old();
        $slug = $data['slug'];
        if ($data['status'] === 'published') {
            flash('community_ok', 'شوکیس شما منتشر شد 🎉');
            redirect('/s/' . $slug);
        }
        flash('community_ok', 'پیش‌نویس شوکیس ذخیره شد.');
        redirect('/s/' . $slug . '/edit');
    }

    /* -------- ویرایش -------- */
    public function edit(array $params): void
    {
        $this->requireVerified();
        $user = $this->currentUser();
        $s = $this->ownedBySlug((string) ($params['slug'] ?? ''), (int) $user['id']);

        $this->view('showcase/form', [
            'title'      => 'ویرایش شوکیس — اینوتیکا',
            'nav_active' => 'community',
            'mode'       => 'edit',
            's'          => $s,
            'allTools'   => Tool::allSorted(),
            'usedTools'  => array_map(static fn ($t) => (int) $t['id'], Tool::forPost((int) $s['id'])),
            'media'      => Showcase::media((int) $s['id']),
        ]);
    }

    public function update(array $params): void
    {
        $this->requirePost();
        $this->requireVerified();
        $user = $this->currentUser();
        $s = $this->ownedBySlug((string) ($params['slug'] ?? ''), (int) $user['id']);
        $id = (int) $s['id'];

        [$data, $error] = $this->validate();
        if ($error !== null) {
            set_old($_POST);
            flash('error', $error);
            redirect('/s/' . $s['slug'] . '/edit');
        }

        // کاور: نگه‌داری فعلی مگر کاور جدید آپلود شود
        $data['cover_image'] = $s['cover_image'];
        $oldCover = null;
        if (!empty($_FILES['cover']['name'])) {
            try {
                $cover = MediaUploader::saveImage($_FILES['cover'], MediaUploader::COVER_MAX_BYTES, true);
                $oldCover = $s['cover_image'];
                $data['cover_image'] = $cover['path'];
            } catch (\RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect('/s/' . $s['slug'] . '/edit');
            }
        }

        // اگر عنوان عوض شد و هنوز پیش‌نویس است، slug را تازه کن
        $data['slug'] = $s['slug'];
        if ($s['status'] === 'draft' && trim($data['title']) !== trim((string) $s['title'])) {
            $data['slug'] = Showcase::uniqueSlug($data['title'], $id);
        }

        $wasPublished = $s['status'] === 'published';

        Showcase::update($id, $data);
        Tool::syncForPost($id, (array) post('tools', []));

        // گالری جدید (افزودنی، با احترام به سقف ۵)
        $room = max(0, 5 - Showcase::mediaCount($id));
        if ($room > 0) {
            $gallery = MediaUploader::saveGallery('screenshots', $room);
            $sort = Showcase::mediaCount($id);
            foreach ($gallery as $g) {
                Showcase::addMedia($id, $g['path'], $g['thumb_path'], $sort++);
            }
        }

        // شمارندهٔ showcases فقط هنگام گذار draft→published
        if (!$wasPublished && $data['status'] === 'published') {
            User::incr((int) $user['id'], 'showcases_count', 1);
        }

        if ($oldCover) {
            MediaUploader::delete($oldCover);
        }

        flash('community_ok', 'شوکیس به‌روزرسانی شد.');
        redirect('/s/' . $data['slug']);
    }

    public function deleteMedia(array $params): void
    {
        $this->requirePost();
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        $s = $this->ownedBySlug((string) ($params['slug'] ?? ''), (int) $user['id']);
        $mediaId = (int) post('media_id', 0);
        $row = Showcase::deleteMedia($mediaId, (int) $s['id']);
        if ($row) {
            MediaUploader::delete($row['path']);
            MediaUploader::delete($row['thumb_path'] ?? null);
        }
        flash('community_ok', 'تصویر حذف شد.');
        redirect('/s/' . $s['slug'] . '/edit');
    }

    public function destroy(array $params): void
    {
        $this->requirePost();
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        $s = $this->ownedBySlug((string) ($params['slug'] ?? ''), (int) $user['id']);
        $wasPublished = $s['status'] === 'published';
        if (Showcase::softDelete((int) $s['id'], (int) $user['id']) && $wasPublished) {
            User::incr((int) $user['id'], 'showcases_count', -1);
        }
        flash('community_ok', 'شوکیس حذف شد.');
        redirect('/@' . $user['username']);
    }

    /* -------- کمکی -------- */

    /** اعتبارسنجی فیلدهای مشترک؛ برمی‌گرداند [data, errorOrNull] */
    private function validate(): array
    {
        $title   = trim((string) post('title', ''));
        $tagline = trim((string) post('tagline', ''));
        $body    = trim((string) post('body', ''));
        $demo    = trim((string) post('live_demo_url', ''));
        $stack   = trim((string) post('tech_stack', ''));
        $status  = post('status') === 'published' ? 'published' : 'draft';

        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            return [[], 'عنوان باید بین ۳ تا ۱۲۰ نویسه باشد.'];
        }
        if (mb_strlen($tagline) > 160) {
            return [[], 'تگ‌لاین حداکثر ۱۶۰ نویسه است.'];
        }
        if (mb_strlen($body) < 20) {
            return [[], 'توضیحات باید حداقل ۲۰ نویسه باشد.'];
        }
        $demoUrl = null;
        if ($demo !== '') {
            $demoUrl = safe_http_url($demo);
            if ($demoUrl === null) {
                return [[], 'لینک دمو باید یک آدرس معتبر http/https باشد.'];
            }
        }

        return [[
            'title'         => $title,
            'tagline'       => $tagline !== '' ? $tagline : null,
            'body'          => $body,
            'live_demo_url' => $demoUrl,
            'tech_stack'    => $stack !== '' ? mb_substr($stack, 0, 500) : null,
            'status'        => $status,
        ], null];
    }

    /** واکشی شوکیس متعلق به کاربر یا 404 */
    private function ownedBySlug(string $slug, int $userId): array
    {
        $s = Database::fetch(
            "SELECT * FROM posts WHERE slug = ? AND type = 'showcase' AND deleted_at IS NULL LIMIT 1",
            [$slug]
        );
        if (!$s || (int) $s['user_id'] !== $userId) {
            abort(404);
        }
        return $s;
    }
}
