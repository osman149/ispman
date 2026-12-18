<?php /** @var array|null $customer */ ?>
<div class="position-relative" data-customer-picker data-url="<?= e(url('/customers/lookup')) ?>">
  <input type="hidden" name="customer_id" value="<?= e($customer['id'] ?? '') ?>">
  <input type="search" class="form-control<?= is_invalid($errors ?? [], 'customer_id') ?>" autocomplete="off" value="<?= e($customer ? $customer['customer_code'] . ' · ' . $customer['full_name'] . ' · ' . $customer['phone'] : '') ?>" placeholder="<?= e(__('payments.pick_customer')) ?>" aria-label="<?= e(__('payments.customer')) ?>">
  <div class="list-group position-absolute w-100 shadow-sm" style="z-index:30;max-height:260px;overflow:auto" hidden></div>
  <?= err($errors ?? [], 'customer_id') ?>
</div>
