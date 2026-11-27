<?php $editing = $event !== null; ?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $editing ? 'Edit' : 'Add' ?> calendar reminder | MoniTrack</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= e(url('/assets/css/app.css')) ?>" rel="stylesheet"><link href="<?= e(url('/assets/css/design.css')) ?>" rel="stylesheet"></head>
<body class="app-page">
<?php $activePage = 'calendar'; require __DIR__ . '/../partials/navigation.php'; ?>
<main class="container form-shell">
    <a class="back-link" href="<?= e(url('/calendar')) ?>">← Financial Calendar</a><p class="eyebrow">PERSONAL REMINDER</p><h1 class="page-title"><?= $editing ? 'Edit reminder' : 'Add a reminder' ?></h1><p class="muted">Add a personal financial date to your calendar.</p>
    <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><strong>Review the highlighted fields.</strong></div><?php endif; ?>
    <form class="form-panel" method="post" action="<?= e(url($editing ? '/calendar/reminders/update' : '/calendar/reminders/store')) ?>" data-client-validation novalidate>
        <?= csrf_field() ?>
        <?php if ($editing): ?><input type="hidden" name="calendar_event_id" value="<?= (int) ($event['calendar_event_id'] ?? $values['calendar_event_id']) ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-12"><label class="form-label" for="reminder-title">Title <span class="required-mark">*</span></label><input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" type="text" id="reminder-title" name="title" maxlength="150" value="<?= old($values, 'title') ?>" required><?php if(isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="event-date">Event date <span class="required-mark">*</span></label><input class="form-control <?= isset($errors['event_date']) ? 'is-invalid' : '' ?>" type="date" id="event-date" name="event_date" value="<?= old($values, 'event_date') ?>" required><?php if(isset($errors['event_date'])): ?><div class="invalid-feedback"><?= e($errors['event_date']) ?></div><?php endif; ?></div>
            <div class="col-md-6"><label class="form-label" for="event-type">Event type <span class="required-mark">*</span></label><select class="form-select <?= isset($errors['event_type']) ? 'is-invalid' : '' ?>" id="event-type" name="event_type" required><?php foreach ($eventTypes as $type): ?><option value="<?= e($type) ?>" <?= ($values['event_type'] ?? 'Reminder') === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?></select><?php if(isset($errors['event_type'])): ?><div class="invalid-feedback"><?= e($errors['event_type']) ?></div><?php endif; ?></div>
            <div class="col-12"><label class="form-label" for="reminder-description">Description <span class="text-muted">(optional)</span></label><textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="reminder-description" name="description" rows="4" maxlength="5000"><?= old($values, 'description') ?></textarea><?php if(isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?></div>
        </div>
        <div class="form-actions"><a class="btn btn-outline-secondary" href="<?= e(url('/calendar')) ?>">Cancel</a><button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add reminder' ?></button></div>
    </form>
</main>
<script src="<?= e(url('/assets/js/app.js')) ?>" defer></script>
</body></html>
