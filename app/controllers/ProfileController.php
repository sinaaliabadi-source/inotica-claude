<?php
/**
 * ProfileController — پروفایل عمومی کاربر در آدرس /@{slug} با شوکیس‌های او.
 */
final class ProfileController extends Controller
{
    protected string $layout = 'public';

    public function show(array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $user = User::findBySlug($slug);
        if (!$user) {
            abort(404);
        }

        $this->view('profile/show', [
            'title'       => e($user['name']) . ' — اینوتیکا',
            'nav_active'  => '',
            'profileUser' => $user,
            'showcases'   => Showcase::forUser((int) $user['id']),
        ]);
    }
}
