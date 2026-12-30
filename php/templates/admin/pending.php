<?php

use App\Core\Csrf;
use App\Core\View;

$titel = 'Registrierungen freischalten';
$aktiv = 'admin';
ob_start();
?>
<h2>Registrierungen freischalten</h2>

<?php if (empty($pending)): ?>
  <p>Keine offenen Registrierungen.</p>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Benutzername</th><th>E-Mail</th><th>Registriert am</th><th>Aktionen</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($pending as $nutzer): ?>
      <tr>
        <td><?= View::e($nutzer['username'] ?? '') ?></td>
        <td><?= View::e($nutzer['email']) ?></td>
        <td><?= View::e($nutzer['created_at'] ?? '') ?></td>
        <td>
          <form method="post" action="/admin/approve" style="display:inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= View::e((string) $nutzer['id']) ?>">
            <button type="submit" class="primar">Freischalten</button>
          </form>
          <form method="post" action="/admin/reject" style="display:inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= View::e((string) $nutzer['id']) ?>">
            <button type="submit" class="gefahr">Ablehnen</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php
$inhalt = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
