<?php /** دانلودها و لایسنس‌های خریدار — همهٔ کلیدهای فعال متصل به حساب */ ?>
<div class="card">
    <?php if (!empty($keys)): ?>
        <table class="admin-table">
            <thead><tr><th>محصول</th><th>سفارش</th><th>کلید لایسنس</th><th>وضعیت</th><th>دانلود</th></tr></thead>
            <tbody>
            <?php foreach ($keys as $k): ?>
                <?php $remain = (int) $k['max_downloads'] - (int) $k['download_count']; ?>
                <tr>
                    <td><?= e($k['product_title']) ?></td>
                    <td><a href="<?= e(url('/buyer/orders')) ?>"><?= e($k['order_code']) ?></a></td>
                    <td><code class="key-code"><?= e($k['key_code']) ?></code></td>
                    <td><span class="pill"><?= $k['status'] === 'active' ? 'فعال' : e($k['status']) ?></span></td>
                    <td>
                        <?php if ($k['status'] === 'active' && $remain > 0): ?>
                            <a href="<?= e(url('/download/' . $k['download_token'])) ?>" class="btn btn-primary btn-sm">دانلود</a>
                            <span class="muted">(<?= fa_digits($remain) ?> بار)</span>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">هنوز فایل یا لایسنس قابل دانلودی ندارید.</p>
    <?php endif; ?>
</div>
