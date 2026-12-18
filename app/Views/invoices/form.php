<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.invoices'), 'url' => '/invoices'],
  ['label' => $title, 'url' => null],
]]) ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/invoices')) ?>"><?= e(__('common.cancel')) ?></a></div>
<form method="post" action="<?= e(url('/invoices')) ?>" novalidate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
<fieldset class="group"><legend><?= e(__('common.customer')) ?></legend><?= \App\Core\View::partial('partials/customer_picker', ['customer' => $customer, 'errors' => $errors]) ?></fieldset>
<fieldset class="group"><legend><?= e(__('invoices.items')) ?></legend><?= err($errors, 'items') ?>
  <div class="table-responsive"><table class="table align-middle" id="lines"><thead><tr><th style="width:150px"><?= e(__('invoices.type')) ?></th><th><?= e(__('invoices.description')) ?></th><th style="width:90px"><?= e(__('invoices.qty')) ?></th><th style="width:150px"><?= e(__('invoices.unit')) ?></th><th></th></tr></thead><tbody>
  <?php $n = max(1, count($old['desc'] ?? [])); for ($k = 0; $k < $n; $k++): ?><tr>
    <td><select class="form-select" name="type[]"><?php foreach (['installation', 'equipment', 'late_fee', 'other'] as $t): ?><option value="<?= $t ?>"<?= selected($old['type'][$k] ?? 'installation', $t) ?>><?= e(__('invoices.type.' . $t)) ?></option><?php endforeach; ?></select></td>
    <td><input class="form-control" name="desc[]" maxlength="255" value="<?= e($old['desc'][$k] ?? '') ?>"></td>
    <td><input class="form-control" name="qty[]" inputmode="decimal" value="<?= e($old['qty'][$k] ?? '1') ?>"></td>
    <td><input class="form-control" name="price[]" inputmode="decimal" value="<?= e($old['price'][$k] ?? '') ?>"></td>
    <td><button type="button" class="btn btn-sm btn-outline-secondary" data-remove-line aria-label="<?= e(__('common.delete')) ?>"><i class="bi bi-x-lg"></i></button></td></tr><?php endfor; ?></tbody></table></div>
  <button type="button" class="btn btn-sm btn-outline-primary" id="addLine"><i class="bi bi-plus-lg me-1"></i><?= e(__('invoices.add_line')) ?></button>
  <div class="row g-3 mt-2"><div class="col-md-3"><label class="form-label" for="discount"><?= e(__('invoices.discount')) ?></label><input class="form-control<?= is_invalid($errors, 'discount') ?>" id="discount" name="discount" inputmode="decimal" value="<?= old($old, 'discount') ?>"><?= err($errors, 'discount') ?></div>
  <div class="col-md-4"><label class="form-label" for="due_date"><?= e(__('invoices.due_optional')) ?></label><input type="date" class="form-control<?= is_invalid($errors, 'due_date') ?>" id="due_date" name="due_date" value="<?= old($old, 'due_date') ?>"><?= err($errors, 'due_date') ?></div>
  <div class="col-md-3 d-flex align-items-end"><span class="text-muted small"><?= e(__('settings.tax')) ?>: <?= e(num($taxPct)) ?>%</span></div></div></fieldset>
<button class="btn btn-primary"><?= e(__('common.submit')) ?></button></form>
<?php ob_start(); ?><script>
document.getElementById('addLine').addEventListener('click',()=>{const tb=document.querySelector('#lines tbody');const r=tb.rows[0].cloneNode(true);r.querySelectorAll('input').forEach(i=>i.value=i.name==='qty[]'?'1':'');tb.appendChild(r);});
document.querySelector('#lines').addEventListener('click',e=>{if(e.target.closest('[data-remove-line]')){const tb=document.querySelector('#lines tbody');if(tb.rows.length>1)e.target.closest('tr').remove();}});
</script><?php $scripts = ob_get_clean(); ?>
