<?php
$queue = $queue ?? [];
$logs = $logs ?? [];
$s = $sms ?? []; $e = $email ?? []; $w = $whatsapp ?? [];
$hasSmsKey = !empty($s['api_key']); $hasSmtpPass = !empty($e['password']); $hasWaToken = !empty($w['access_token']);
$badge = fn(string $st) => ['success' => 'success', 'failed' => 'danger', 'skipped' => 'secondary', 'queued' => 'warning', 'sent' => 'success'][$st] ?? 'secondary';
?>
<div class="page-head">
  <div><h1 class="mb-0"><?= e(__('integrations.title')) ?></h1><div class="text-muted small"><?= e(__('integrations.subtitle')) ?></div></div>
  <div class="d-flex gap-2">
    <form method="post" action="<?= e(url('/integrations/process')) ?>"><?= csrf_field() ?><input type="hidden" name="limit" value="25"><button class="btn btn-outline-primary btn-sm"><i class="bi bi-send me-1"></i><?= e(__('integrations.process_queue')) ?></button></form>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/settings')) ?>"><?= e(__('nav.settings')) ?></a>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php foreach (['sms' => ['bi-chat-dots','SMS'], 'email' => ['bi-envelope','Email'], 'whatsapp' => ['bi-whatsapp','WhatsApp']] as $ch => $meta): $q = $queue[$ch] ?? ['queued'=>0,'sent'=>0,'failed'=>0]; ?>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-2"><div class="fw-semibold"><i class="bi <?= $meta[0] ?> me-1"></i><?= e($meta[1]) ?></div>
        <span class="badge text-bg-<?= (($ch==='sms'?$s['enabled']??false:($ch==='email'?$e['enabled']??false:$w['enabled']??false)) ? 'success' : 'secondary') ?>"><?= e((($ch==='sms'?$s['enabled']??false:($ch==='email'?$e['enabled']??false:$w['enabled']??false)) ? __('integrations.enabled') : __('integrations.disabled'))) ?></span></div>
      <div class="small text-muted"><?= e(__('integrations.queued')) ?>: <strong><?= e(num((int)$q['queued'])) ?></strong> · <?= e(__('integrations.sent')) ?>: <strong><?= e(num((int)$q['sent'])) ?></strong> · <?= e(__('integrations.failed')) ?>: <strong class="text-danger"><?= e(num((int)$q['failed'])) ?></strong></div>
    </div></div></div>
  <?php endforeach; ?>
</div>

<div class="card mb-3" id="sms">
  <div class="card-header"><strong><i class="bi bi-chat-dots me-1"></i><?= e(__('integrations.sms_title')) ?></strong></div>
  <div class="card-body">
    <form method="post" action="<?= e(url('/integrations')) ?>" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="section" value="sms">
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.status')) ?></label><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="notify_queue_sms" value="1" id="notify_queue_sms"<?= !empty($s['enabled']) ? ' checked' : '' ?>><label class="form-check-label" for="notify_queue_sms"><?= e(__('integrations.enable_queue')) ?></label></div></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.provider')) ?></label><select class="form-select" name="sms_provider"><?php foreach ($smsProviders as $k=>$label): ?><option value="<?= e($k) ?>"<?= (($s['provider']??'generic')===$k)?' selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-4"><label class="form-label"><?= e(__('integrations.gateway_url')) ?></label><input class="form-control<?= is_invalid($errors,'sms_gateway_url') ?>" name="sms_gateway_url" value="<?= e((string)($s['gateway_url']??'')) ?>" placeholder="https://api.example.com/send"><?= err($errors,'sms_gateway_url') ?></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.http_method')) ?></label><select class="form-select" name="sms_http_method"><option value="GET"<?= (($s['http_method']??'GET')==='GET')?' selected':'' ?>>GET</option><option value="POST"<?= (($s['http_method']??'')==='POST')?' selected':'' ?>>POST</option></select></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.locale')) ?></label><select class="form-select" name="sms_locale"><option value="en"<?= (($s['locale']??'en')==='en')?' selected':'' ?>>English</option><option value="bn"<?= (($s['locale']??'')==='bn')?' selected':'' ?>>Bangla</option></select></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.sender_id')) ?></label><input class="form-control" name="sms_sender_id" value="<?= e((string)($s['sender_id']??'')) ?>"></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.api_key')) ?></label><input class="form-control" type="password" name="sms_api_key" autocomplete="new-password" placeholder="<?= e($hasSmsKey ? __('integrations.secret_set') : __('integrations.secret_not_set')) ?>"><div class="form-text"><?= e($hasSmsKey ? __('integrations.leave_blank_keep') : __('integrations.required_for_live')) ?></div></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.param_to')) ?></label><input class="form-control" name="sms_param_to" value="<?= e((string)($s['param_to']??'to')) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.param_message')) ?></label><input class="form-control" name="sms_param_message" value="<?= e((string)($s['param_message']??'message')) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.param_sender')) ?></label><input class="form-control" name="sms_param_sender" value="<?= e((string)($s['param_sender']??'sender')) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.timeout')) ?></label><input class="form-control" type="number" min="5" max="60" name="sms_timeout" value="<?= e((string)($s['timeout']??20)) ?>"></div>
      <div class="col-md-8"><label class="form-label"><?= e(__('integrations.extra_params')) ?></label><textarea class="form-control" name="sms_extra_params" rows="2" placeholder="type=text&#10;route=1"><?= e((string)($s['extra_params']??'')) ?></textarea><div class="form-text"><?= e(__('integrations.extra_params_hint')) ?></div></div>
      <div class="col-md-4 d-flex align-items-end gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="clear_sms_api_key" value="1" id="clear_sms_api_key"><label class="form-check-label" for="clear_sms_api_key"><?= e(__('integrations.clear_secret')) ?></label></div><button class="btn btn-primary ms-auto"><?= e(__('common.save')) ?></button></div>
    </form>
    <hr>
    <form method="post" action="<?= e(url('/integrations/test')) ?>" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="channel" value="sms">
      <div class="col-md-4"><label class="form-label"><?= e(__('integrations.test_recipient')) ?></label><input class="form-control" name="recipient" placeholder="01XXXXXXXXX"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('integrations.test_message')) ?></label><input class="form-control" name="message" placeholder="BOL test SMS"></div>
      <div class="col-md-2"><button class="btn btn-outline-secondary w-100"><?= e(__('integrations.send_test')) ?></button></div>
    </form>
  </div>
</div>
<div class="card mb-3" id="email">
  <div class="card-header"><strong><i class="bi bi-envelope me-1"></i><?= e(__('integrations.email_title')) ?></strong></div>
  <div class="card-body">
    <form method="post" action="<?= e(url('/integrations')) ?>" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="section" value="email">
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.status')) ?></label><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="notify_queue_email" value="1" id="notify_queue_email"<?= !empty($e['enabled']) ? ' checked' : '' ?>><label class="form-check-label" for="notify_queue_email"><?= e(__('integrations.enable_queue')) ?></label></div></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.transport')) ?></label><select class="form-select" name="email_transport"><option value="smtp"<?= (($e['transport']??'smtp')==='smtp')?' selected':'' ?>>SMTP</option><option value="phpmail"<?= (($e['transport']??'')==='phpmail')?' selected':'' ?>>PHP mail()</option></select></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.smtp_host')) ?></label><input class="form-control" name="smtp_host" value="<?= e((string)($e['host']??'')) ?>"></div>
      <div class="col-md-1"><label class="form-label"><?= e(__('integrations.port')) ?></label><input class="form-control" type="number" name="smtp_port" value="<?= e((string)($e['port']??587)) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.encryption')) ?></label><select class="form-select" name="smtp_encryption"><option value="tls"<?= (($e['encryption']??'tls')==='tls')?' selected':'' ?>>TLS</option><option value="ssl"<?= (($e['encryption']??'')==='ssl')?' selected':'' ?>>SSL</option><option value="none"<?= (($e['encryption']??'')==='none')?' selected':'' ?>>None</option></select></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.locale')) ?></label><select class="form-select" name="email_locale"><option value="en"<?= (($e['locale']??'en')==='en')?' selected':'' ?>>English</option><option value="bn"<?= (($e['locale']??'')==='bn')?' selected':'' ?>>Bangla</option></select></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.smtp_username')) ?></label><input class="form-control" name="smtp_username" value="<?= e((string)($e['username']??'')) ?>"></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.smtp_password')) ?></label><input class="form-control" type="password" name="smtp_password" autocomplete="new-password" placeholder="<?= e($hasSmtpPass ? __('integrations.secret_set') : __('integrations.secret_not_set')) ?>"><div class="form-text"><?= e($hasSmtpPass ? __('integrations.leave_blank_keep') : '') ?></div></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.from_address')) ?></label><input class="form-control<?= is_invalid($errors,'mail_from_address') ?>" name="mail_from_address" value="<?= e((string)($e['from']??'')) ?>" placeholder="billing@example.com"><?= err($errors,'mail_from_address') ?></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.from_name')) ?></label><input class="form-control" name="mail_from_name" value="<?= e((string)($e['from_name']??'')) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.timeout')) ?></label><input class="form-control" type="number" min="5" max="60" name="smtp_timeout" value="<?= e((string)($e['timeout']??20)) ?>"></div>
      <div class="col-md-10 d-flex align-items-end gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="clear_smtp_password" value="1" id="clear_smtp_password"><label class="form-check-label" for="clear_smtp_password"><?= e(__('integrations.clear_secret')) ?></label></div><button class="btn btn-primary ms-auto"><?= e(__('common.save')) ?></button></div>
    </form>
    <hr>
    <form method="post" action="<?= e(url('/integrations/test')) ?>" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="channel" value="email">
      <div class="col-md-4"><label class="form-label"><?= e(__('integrations.test_recipient')) ?></label><input class="form-control" name="recipient" placeholder="user@example.com"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('integrations.test_message')) ?></label><input class="form-control" name="message" placeholder="BOL test email"></div>
      <div class="col-md-2"><button class="btn btn-outline-secondary w-100"><?= e(__('integrations.send_test')) ?></button></div>
    </form>
  </div>
</div>

<div class="card mb-3" id="whatsapp">
  <div class="card-header"><strong><i class="bi bi-whatsapp me-1"></i><?= e(__('integrations.whatsapp_title')) ?></strong></div>
  <div class="card-body">
    <form method="post" action="<?= e(url('/integrations')) ?>" class="row g-3">
      <?= csrf_field() ?><input type="hidden" name="section" value="whatsapp">
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.status')) ?></label><div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="notify_queue_whatsapp" value="1" id="notify_queue_whatsapp"<?= !empty($w['enabled']) ? ' checked' : '' ?>><label class="form-check-label" for="notify_queue_whatsapp"><?= e(__('integrations.enable_queue')) ?></label></div></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.provider')) ?></label><select class="form-select" name="whatsapp_provider"><?php foreach ($waProviders as $k=>$label): ?><option value="<?= e($k) ?>"<?= (($w['provider']??'meta')===$k)?' selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.api_version')) ?></label><input class="form-control" name="whatsapp_api_version" value="<?= e((string)($w['api_version']??'v20.0')) ?>"></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.phone_number_id')) ?></label><input class="form-control" name="whatsapp_phone_number_id" value="<?= e((string)($w['phone_number_id']??'')) ?>"></div>
      <div class="col-md-3"><label class="form-label"><?= e(__('integrations.access_token')) ?></label><input class="form-control" type="password" name="whatsapp_access_token" autocomplete="new-password" placeholder="<?= e($hasWaToken ? __('integrations.secret_set') : __('integrations.secret_not_set')) ?>"><div class="form-text"><?= e($hasWaToken ? __('integrations.leave_blank_keep') : __('integrations.required_for_live')) ?></div></div>
      <div class="col-md-4"><label class="form-label"><?= e(__('integrations.gateway_url')) ?></label><input class="form-control<?= is_invalid($errors,'whatsapp_gateway_url') ?>" name="whatsapp_gateway_url" value="<?= e((string)($w['gateway_url']??'')) ?>" placeholder="https://gateway.example.com/send (generic only)"><?= err($errors,'whatsapp_gateway_url') ?></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.default_cc')) ?></label><input class="form-control" name="whatsapp_default_country_code" value="<?= e((string)($w['default_cc']??'880')) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.timeout')) ?></label><input class="form-control" type="number" min="5" max="60" name="whatsapp_timeout" value="<?= e((string)($w['timeout']??20)) ?>"></div>
      <div class="col-md-2"><label class="form-label"><?= e(__('integrations.locale')) ?></label><select class="form-select" name="whatsapp_locale"><option value="en"<?= (($w['locale']??'en')==='en')?' selected':'' ?>>English</option><option value="bn"<?= (($w['locale']??'')==='bn')?' selected':'' ?>>Bangla</option></select></div>
      <div class="col-md-2 d-flex align-items-end gap-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="clear_whatsapp_access_token" value="1" id="clear_whatsapp_access_token"><label class="form-check-label" for="clear_whatsapp_access_token"><?= e(__('integrations.clear_secret')) ?></label></div></div>
      <div class="col-12"><button class="btn btn-primary"><?= e(__('common.save')) ?></button> <span class="text-muted small ms-2"><?= e(__('integrations.whatsapp_hint')) ?></span></div>
    </form>
    <hr>
    <form method="post" action="<?= e(url('/integrations/test')) ?>" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="channel" value="whatsapp">
      <div class="col-md-4"><label class="form-label"><?= e(__('integrations.test_recipient')) ?></label><input class="form-control" name="recipient" placeholder="8801XXXXXXXXX"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('integrations.test_message')) ?></label><input class="form-control" name="message" placeholder="BOL test WhatsApp"></div>
      <div class="col-md-2"><button class="btn btn-outline-secondary w-100"><?= e(__('integrations.send_test')) ?></button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center"><strong><i class="bi bi-clock-history me-1"></i><?= e(__('integrations.recent_logs')) ?></strong><span class="text-muted small"><?= e(__('integrations.logs_hint')) ?></span></div>
  <div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead class="table-light"><tr><th><?= e(__('common.date')) ?></th><th><?= e(__('integrations.channel')) ?></th><th><?= e(__('integrations.event')) ?></th><th><?= e(__('common.status')) ?></th><th><?= e(__('integrations.recipient')) ?></th><th><?= e(__('common.message')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($logs as $log): ?>
        <tr>
          <td class="text-nowrap small"><?= e(fmt_dt($log['created_at'] ?? null)) ?></td>
          <td><span class="badge text-bg-light border"><?= e(strtoupper((string)$log['channel'])) ?></span></td>
          <td class="small"><?= e((string)$log['event']) ?></td>
          <td><span class="badge text-bg-<?= $badge((string)$log['status']) ?>"><?= e((string)$log['status']) ?></span></td>
          <td class="small"><?= e((string)($log['recipient'] ?? '')) ?><?php if (!empty($log['customer_name'])): ?><div class="text-muted"><?= e((string)$log['customer_name']) ?></div><?php endif; ?></td>
          <td class="small text-muted" style="max-width:320px;white-space:normal;"><?= e((string)($log['error_text'] ?: ($log['subject'] ?: mb_substr((string)($log['message'] ?? ''),0,80)))) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?><tr><td colspan="6" class="text-center text-muted py-3"><?= e(__('integrations.no_logs')) ?></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
