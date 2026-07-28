<?php
/**
 * FeedController — فید کشف کامیونیتی با تب‌های Trending/Latest/Following
 * و صفحهٔ اختصاصی هر ابزار (/tools/{slug}).
 */
final class FeedController extends CommunityBaseController
{
    private const TABS = ['trending', 'latest', 'following'];

    public function index(): void
    {
        $tab = (string) get('tab', 'trending');
        if (!in_array($tab, self::TABS, true)) {
            $tab = 'trending';
        }
        $page = max(1, (int) get('page', 1));

        // فیلتر ابزار (اختیاری) با slug
        $toolId = null;
        $activeTool = null;
        $toolSlug = trim((string) get('tool', ''));
        if ($toolSlug !== '') {
            $activeTool = Tool::findBySlug($toolSlug);
            $toolId = $activeTool ? (int) $activeTool['id'] : null;
        }

        $viewerId = Auth::id();
        if ($tab === 'following' && !$viewerId) {
            redirect('/login');
        }
        $followingIds = ($tab === 'following' && $viewerId) ? Follow::followingIds($viewerId) : [];

        $data = Showcase::feed($tab, $page, 12, $toolId, $followingIds);
        $votedIds = $viewerId ? Upvote::userVotedPostIds($viewerId, array_column($data['items'], 'id')) : [];

        $this->view('showcase/index', [
            'title'       => 'کامیونیتی وایب‌کدرها — اینوتیکا',
            'nav_active'  => 'community',
            'tab'         => $tab,
            'items'       => $data['items'],
            'pages'       => $data['pages'],
            'page'        => $data['page'],
            'allTools'    => Tool::allSorted(),
            'activeTool'  => $activeTool,
            'votedIds'    => $votedIds,
            'viewerId'    => $viewerId,
        ]);
    }

    /** شوکیس‌های ذخیره‌شدهٔ کاربر — /bookmarks */
    public function bookmarks(): void
    {
        $this->requireLogin();
        $viewerId = (int) Auth::id();
        $items = Bookmark::showcasesFor($viewerId);
        $votedIds = Upvote::userVotedPostIds($viewerId, array_column($items, 'id'));

        $this->view('showcase/bookmarks', [
            'title'      => 'ذخیره‌شده‌ها — اینوتیکا',
            'nav_active' => 'community',
            'items'      => $items,
            'votedIds'   => $votedIds,
            'viewerId'   => $viewerId,
        ]);
    }

    public function tool(array $params): void
    {
        $tool = Tool::findBySlug((string) ($params['slug'] ?? ''));
        if (!$tool) {
            abort(404);
        }
        $tab = (string) get('tab', 'trending');
        if (!in_array($tab, ['trending', 'latest'], true)) {
            $tab = 'trending';
        }
        $page = max(1, (int) get('page', 1));

        $viewerId = Auth::id();
        $data = Showcase::feed($tab, $page, 12, (int) $tool['id']);
        $votedIds = $viewerId ? Upvote::userVotedPostIds($viewerId, array_column($data['items'], 'id')) : [];

        $this->view('feed/tool', [
            'title'      => 'شوکیس‌های ساخته‌شده با ' . $tool['name'] . ' — اینوتیکا',
            'nav_active' => 'community',
            'tool'       => $tool,
            'tab'        => $tab,
            'items'      => $data['items'],
            'pages'      => $data['pages'],
            'page'       => $data['page'],
            'votedIds'   => $votedIds,
            'viewerId'   => $viewerId,
        ]);
    }
}
