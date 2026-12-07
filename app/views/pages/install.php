<?php /* First-run setup page: MySQL connection form that prepares the BrainLoop database tables. */ ?>
<section class="container section">
  <header class="page-heading"><div><p class="eyebrow">LOCAL SETUP</p><h1>Set up your study workspace</h1><p>Connect BrainLoop to local MySQL and prepare the application tables.</p></div></header>
  <div class="form-layout">
    <section class="panel form-panel">
      <div class="notice notice-info" role="note"><?= icon('info',20) ?><span>Run <strong>START_LOCAL.cmd</strong> from the BrainLoop folder first. It starts the local MySQL server and XAMPP Apache. Keep the defaults below if you are using that local setup.</span></div>
      <?php if (!empty($errors['setup'])): ?><div class="notice notice-error" role="alert"><?= icon('info',20) ?><span><?= e($errors['setup']) ?></span></div><?php endif; ?>
      <form method="post" action="<?= e(url('/setup')) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-field"><label for="setup-host">Database host</label><select id="setup-host" name="host"><option value="127.0.0.1" <?= old('host','127.0.0.1') === '127.0.0.1' ? 'selected' : '' ?>>127.0.0.1</option><option value="localhost" <?= old('host') === 'localhost' ? 'selected' : '' ?>>localhost</option></select><?= field_error('host') ?></div>
          <div class="form-field"><label for="setup-port">MySQL port</label><input id="setup-port" name="port" type="number" min="1" max="65535" step="1" inputmode="numeric" required value="<?= e(old('port','3306')) ?>" aria-describedby="setup-port-hint"><p id="setup-port-hint" class="field-hint">The default is 3306. Use your MySQL server’s configured port if it is different.</p><?= field_error('port') ?></div>
        </div>
        <div class="form-field"><label for="setup-name">Database name</label><input id="setup-name" name="name" required maxlength="64" pattern="[A-Za-z0-9_]{1,64}" value="<?= e(old('name','brainloop')) ?>" aria-describedby="setup-name-hint"><p id="setup-name-hint" class="field-hint">Use letters, numbers, and underscores. Setup creates the database if needed and keeps compatible existing BrainLoop records.</p><?= field_error('name') ?></div>
        <div class="form-field"><label for="setup-admin-user">MySQL username</label><input id="setup-admin-user" name="admin_user" required maxlength="80" value="<?= e(old('admin_user','root')) ?>" autocomplete="off" aria-describedby="setup-admin-hint"><p id="setup-admin-hint" class="field-hint">The default local connection uses <strong>root</strong>. This is your database login, not your BrainLoop account.</p><?= field_error('admin_user') ?></div>
        <div class="form-field"><label for="setup-admin-password">MySQL password <span class="optional">if set</span></label><input id="setup-admin-password" name="admin_password" type="password" maxlength="4096" autocomplete="off" aria-describedby="setup-password-hint"><p id="setup-password-hint" class="field-hint">Leave blank for the default local connection. If your existing MySQL account has a password, enter it here. Custom connection settings, including that password, are saved in the private application configuration.</p><?= field_error('admin_password') ?></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check',18) ?> Set up BrainLoop</button></div>
      </form>
    </section>
    <aside class="tip-card">
      <span class="empty-icon"><?= icon('decks',30) ?></span><h2>What setup prepares</h2>
      <p>Setup uses your local MySQL connection and creates the eight application tables when they are missing. It does not create or change MySQL server accounts.</p>
      <div class="tip-divider"></div><p><strong>Sample study material</strong><br>A new installation includes Korean Basics, General Knowledge, and Computer Basics: three decks with 30 flashcards.</p>
      <dl class="installer-demo-login"><div><dt>Sample email</dt><dd><code>demo@brainloop.local</code></dd></div><div><dt>Sample password</dt><dd><code>BrainLoop123!</code></dd></div></dl>
      <div class="tip-divider"></div><p><strong>Existing records stay in place.</strong><br>Setup keeps existing accounts, passwords, decks, cards, and review history. Missing sample decks are added; existing decks are not reset.</p>
    </aside>
  </div>
</section>