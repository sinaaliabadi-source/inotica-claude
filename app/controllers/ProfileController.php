<?php
/**
 * ProfileController — پروفایل عمومی (/@username)، ویرایش پروفایل کامیونیتی و فالو.
 */
final class ProfileController extends CommunityBaseController
{
    /* -------- پروفایل عمومی /@username -------- */
    public function show(array $params): void
    {
        $username = trim((string) ($params['username'] ?? ''));
        if (!self::validUsername($username)) {
            abort(404);
        }
        $user = User::findByUsername($username);
        if (!$user) {
            abort(404);
        }

        $viewerId  = Auth::id();
        $isSelf    = $viewerId !== null && (int) $user['id'] === $viewerId;
        $showcases = Showcase::byUser((int) $user['id'], $isSelf);

        $this->view('profile/show', [
            'title'        => '@' . $user['username'] . ' — اینوتیکا',
            'nav_active'   => 'community',
            'profileUser'  => $user,
            'tools'        => Tool::forUser((int) $user['id']),
            'showcases'    => $showcases,
            'isSelf'       => $isSelf,
            'isFollowing'  => $viewerId ? Follow::isFollowing($viewerId, (int) $user['id']) : false,
            'canFollow'    => $viewerId !== null && !$isSelf,
        ]);
    }

    /* -------- ویرایش پروفایل -------- */
    public function edit(): void
    {
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        $this->view('profile/edit', [
            'title'      => 'ویرایش پروفایل — اینوتیکا',
            'nav_active' => 'community',
            'me'         => $user,
            'allTools'   => Tool::allSorted(),
            'myToolIds'  => array_map(static fn ($t) => (int) $t['id'], Tool::forUser((int) $user['id'])),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $user = $this->currentUser();
        if (!$user) {
            redirect('/login');
        }
        $uid = (int) $user['id'];

        $username = trim((string) post('username', ''));
        $username = ltrim($username, '@');

        if (!self::validUsername($username)) {
            flash('error', 'یوزرنیم باید ۳ تا ۳۰ نویسه و فقط شامل حروف انگلیسی، عدد و زیرخط باشد.');
            redirect('/settings/profile');
        }
        if (User::usernameTaken($username, $uid)) {
            flash('error', 'این یوزرنیم قبلاً گرفته شده است.');
            redirect('/settings/profile');
        }

        $bio = trim((string) post('bio', ''));
        if (mb_strlen($bio) > 500) {
            $bio = mb_substr($bio, 0, 500);
        }

        $website = safe_http_url((string) post('website', ''));
        $twitter = self::handle((string) post('twitter', ''));
        $github  = self::handle((string) post('github', ''));
        $discord = trim((string) post('discord', ''));
        $discord = $discord !== '' ? mb_substr($discord, 0, 50) : null;
        $specialties = trim((string) post('specialties', ''));
        $specialties = $specialties !== '' ? mb_substr($specialties, 0, 255) : null;

        // آواتار (اختیاری) — تصویر واقعی، ذخیره در storage، سرو از /media
        $avatar = $user['avatar'] ?? null;
        if (!empty($_FILES['avatar']['name'])) {
            try {
                $saved = MediaUploader::saveImage($_FILES['avatar'], MediaUploader::COVER_MAX_BYTES, false);
                MediaUploader::delete($user['avatar'] ?? null);
                $avatar = $saved['path'];
            } catch (\RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect('/settings/profile');
            }
        }

        User::updateProfile($uid, [
            'username'    => $username,
            'bio'         => $bio !== '' ? $bio : null,
            'avatar'      => $avatar,
            'website'     => $website,
            'twitter'     => $twitter,
            'github'      => $github,
            'discord'     => $discord,
            'specialties' => $specialties,
        ]);

        Tool::syncForUser($uid, (array) post('tools', []));
        $_SESSION['auth']['name'] = $user['name'];

        flash('community_ok', 'پروفایل به‌روزرسانی شد.');
        redirect('/@' . $username);
    }

    /* -------- فالو / آنفالو -------- */
    public function toggleFollow(array $params): void
    {
        $this->requirePost();
        $me = Auth::id();
        if (!$me) {
            redirect('/login');
        }
        $targetId = (int) ($params['id'] ?? 0);
        $target   = $targetId ? User::find($targetId) : null;
        if (!$target || $targetId === $me) {
            abort(404);
        }

        if (!RateLimiter::attempt('follow')) {
            flash('error', 'تعداد درخواست‌ها زیاد است. کمی بعد تلاش کنید.');
            redirect('/@' . ($target['username'] ?? ''));
        }

        if (Follow::isFollowing($me, $targetId)) {
            Follow::unfollow($me, $targetId);
        } else {
            if (Follow::follow($me, $targetId)) {
                Notification::push($targetId, $me, Notification::TYPE_FOLLOW, 'user', $me);
            }
        }

        $back = $target['username'] ? '/@' . $target['username'] : '/community';
        redirect($back);
    }

    /* -------- کمکی -------- */
    public static function validUsername(string $u): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_]{3,30}$/', $u);
    }

    /** نرمال‌سازی هندل شبکهٔ اجتماعی (بدون @، فقط نویسه‌های مجاز) */
    private static function handle(string $v): ?string
    {
        $v = ltrim(trim($v), '@');
        if ($v === '') {
            return null;
        }
        $v = preg_replace('/[^A-Za-z0-9_\.]/', '', $v) ?? '';
        return $v !== '' ? mb_substr($v, 0, 50) : null;
    }
}
