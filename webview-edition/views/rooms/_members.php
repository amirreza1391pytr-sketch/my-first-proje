<?php /** @var array $members @var string $me_id */ if ($members === []): ?>
  <?= \App\Core\View::partial('components/empty_state', ['icon' => 'users', 'title' => 'عضوی در اتاق نیست', 'text' => 'با کد اتاق دوستانت را دعوت کن.']) ?>
<?php else: foreach ($members as $m): ?><?= \App\Core\View::partial('components/member_card', ['m' => $m, 'is_me' => (string)$m['id'] === $me_id]) ?><?php endforeach; endif; ?>
