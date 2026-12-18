<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.payments'), 'url' => '/payments'],
  ['label' => $title, 'url' => null],
]]) ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/payments')) ?>"><?= e(__('common.cancel')) ?></a></div>
<form method="post" action="<?= e(url('/payments')) ?>" novalidate id="payForm"><?= csrf_field() ?><input type="hidden" name="idem" value="<?= e($idem) ?>">
<div class="row g-3"><div class="col-lg-7">
  <fieldset class="group"><legend><?= e(__('payments.customer')) ?></legend><?= \App\Core\View::partial('partials/customer_picker', ['customer' => $customer, 'errors' => $errors]) ?>
    <div class="row g-3 mt-1" id="custInfo" hidden><div class="col-6"><div class="kpi rose"><div class="v" id="infoDue">—</div><div class="l"><?= e(__('payments.outstanding')) ?></div></div></div><div class="col-6"><div class="kpi teal"><div class="v" id="infoAdv">—</div><div class="l"><?= e(__('payments.advance')) ?></div></div></div></div></fieldset>
  <fieldset class="group"><legend><?= e(__('payments.amount')) ?></legend><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="amount"><?= e(__('payments.amount')) ?> (BDT) *</label><input class="form-control form-control-lg" id="amount" name="amount" inputmode="decimal" value="<?= old($old, 'amount') ?>" required autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label" for="method"><?= e(__('payments.method')) ?> *</label><select class="form-select form-select-lg" id="method" name="method"><?php foreach (\App\Services\PaymentService::METHODS as $m): ?><option value="<?= $m ?>"<?= selected($old['method'] ?? 'cash', $m) ?>><?= e(__('payments.method.' . $m)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6" id="txnWrap"><label class="form-label" for="gateway_txn_id"><?= e(__('payments.txn')) ?></label><input class="form-control" id="gateway_txn_id" name="gateway_txn_id" value="<?= old($old, 'gateway_txn_id') ?>" autocomplete="off"></div>
    <div class="col-md-6"><label class="form-label" for="reference"><?= e(__('payments.reference')) ?></label><input class="form-control" id="reference" name="reference" maxlength="100" value="<?= old($old, 'reference') ?>"></div>
    <div class="col-md-6"><label class="form-label" for="received_at"><?= e(__('payments.received')) ?></label><input type="datetime-local" class="form-control" id="received_at" name="received_at" max="<?= e(date('Y-m-d\TH:i')) ?>" value="<?= old($old, 'received_at') ?>"></div></div></fieldset></div>
<div class="col-lg-5"><fieldset class="group"><legend><?= e(__('payments.allocation')) ?></legend><p class="small text-muted mb-2"><?= e(__('payments.auto_alloc')) ?></p><div id="openInvoices" class="small text-muted"><?= e(__('payments.pick_customer')) ?></div></fieldset>
  <button class="btn btn-teal btn-lg w-100" id="payBtn"><i class="bi bi-check2-circle me-1"></i><?= e(__('payments.collect')) ?></button><div class="form-text mt-2"><?= e(__('payments.save_hint')) ?></div></div></div></form>
<?php ob_start(); ?><script>
(function(){
  const base=document.querySelector('meta[name=base-url]').content, picker=document.querySelector('[data-customer-picker]'), pre=<?= (int) $preInvoice ?>;
  const money=v=>'৳'+Number(v).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
  const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  async function load(id){
    const r=await bolFetch(base+'/payments/customer/'+id); const j=await r.json(); if(!j.ok)return;
    document.getElementById('custInfo').hidden=false; document.getElementById('infoDue').textContent=money(j.outstanding); document.getElementById('infoAdv').textContent=money(j.advance);
    document.getElementById('openInvoices').innerHTML=j.invoices.length?j.invoices.map(i=>`<label class="d-flex justify-content-between align-items-center border rounded p-2 mb-2"><span><input class="form-check-input me-2" type="checkbox" name="invoice_ids[]" value="${i.id}" data-due="${i.due}" ${i.id===pre?'checked':''}>${esc(i.invoice_no)} <span class="text-muted">· due ${esc(i.due_date)}${i.status==='overdue'?' <span class=\'badge text-bg-danger\'>overdue</span>':''}</span></span><strong>${money(i.due)}</strong></label>`).join(''):'—';
    if(pre){const c=document.querySelector('input[name="invoice_ids[]"]:checked'); if(c&&!document.getElementById('amount').value)document.getElementById('amount').value=c.dataset.due;}
  }
  picker.addEventListener('customer:selected',e=>load(e.detail.id));
  const cur=picker.querySelector('input[type=hidden]').value; if(cur)load(cur);
  document.getElementById('openInvoices').addEventListener('change',()=>{const s=[...document.querySelectorAll('input[name="invoice_ids[]"]:checked')]; if(s.length)document.getElementById('amount').value=s.reduce((a,c)=>a+Math.round(parseFloat(c.dataset.due)*100),0)/100;});
  const m=document.getElementById('method'),tw=document.getElementById('txnWrap'); const sync=()=>{tw.hidden=m.value==='cash';}; m.addEventListener('change',sync); sync();
  document.getElementById('payForm').addEventListener('submit',e=>{const b=document.getElementById('payBtn'); if(b.disabled){e.preventDefault();return;} b.disabled=true;});
})();
</script><?php $scripts = ob_get_clean(); ?>
