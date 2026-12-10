<?php use Dasintranet\Framework\View; use App\Services\Demo; ?><p><?= Demo::t('Compara el número de filas antes y después de confirmar o revertir.','Compare row counts before and after commit or rollback.') ?></p><form method="post"><input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><button name="action" value="commit">Commit</button> <button name="action" value="rollback">Rollback</button></form><?= View::partial('partials.result', compact('result')) ?><pre>Db::transaction(fn() =&gt; Db::insert($sql, $params));
Db::beginTransaction();
Db::rollBack();</pre>
