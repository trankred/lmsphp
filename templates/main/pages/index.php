<?php $pageTitle='Курсы'; require __DIR__.'/../header.php'; ?>
<section class="catalog-heading"><h1>Курсы</h1><p>Выберите курс и продолжайте обучение.</p></section>
<div class="catalog-summary"><span>Всего курсов: <strong><?= count($courses) ?></strong></span><?php if(!isAdmin()): ?><span>Мои курсы: <strong><?= count($enrolled) ?></strong></span><?php endif; ?></div>
<?php if(!$courses): ?><p class="panel">Курсы пока не созданы.</p><?php endif; ?>
<div class="cards course-cards">
<?php foreach($courses as $course): $id=(int)$course['id']; $joined=in_array($id,array_map('intval',$enrolled),true); $count=(int)$course['quiz_count']; $done=(int)($course['completed_quizzes']??0); $materials=(int)($slideProgress[$id]['total']??0); $read=(int)($slideProgress[$id]['done']??0); ?>
<article class="panel course-card"><div class="course-banner" aria-hidden="true"><?php if(in_array($id,$coverIds??[],true)): ?><img src="<?= e(url('cover.php?id='.$id)) ?>" alt="" loading="lazy"><?php else: ?><svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v15M12 5C8 2 4 3 2 4v15c4-2 7-1 10 1 3-2 6-3 10-1V4c-2-1-6-2-10 1Z"/></svg><?php endif; ?></div>
<div class="course-body"><h2><a href="<?= e(url('course.php?id='.$id)) ?>"><?= e($course['title']) ?></a></h2><p class="course-description"><?= e(strip_tags($course['description']??'')) ?></p><div class="course-meta"><span>▤ Тестов: <?= $count ?></span><span>♙ Участников: <?= (int)$course['student_count'] ?></span></div>
<?php if($joined&&!isAdmin()): ?><div class="course-progress"><label for="progress-<?= $id ?>">Прогресс: <?= $done+$read ?> из <?= $count+$materials ?></label><progress id="progress-<?= $id ?>" max="<?= max(1,$count+$materials) ?>" value="<?= min($done+$read,$count+$materials) ?>"></progress><small>Материалы: <?= $read ?> / <?= $materials ?> · Тесты: <?= $done ?> / <?= $count ?></small></div><?php endif; ?>
<div class="course-actions"><a class="course-button" href="<?= e(url('course.php?id='.$id)) ?>"><?= $joined?'Продолжить':'Открыть' ?> →</a><?php if(isAdmin()): ?><a href="<?= e(url('admin_editor.php?type=course&id='.$id)) ?>">Редактировать</a><?php endif; ?></div></div></article>
<?php endforeach; ?></div>
<?php require __DIR__.'/../footer.php'; ?>
