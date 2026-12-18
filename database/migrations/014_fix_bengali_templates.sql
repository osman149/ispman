-- Phase 7 repair: replace mojibake Bengali notification templates seeded by 013.
-- Safe to run repeatedly; updates only the eight affected 'bn' rows.
UPDATE notification_templates
SET subject = 'BOL ইনভয়েস :invoice',
    body = 'প্রিয় :name,\n\nআপনার BOL ইনভয়েস :invoice (:amount) পরিশোধের শেষ তারিখ :due।\n\nBOL-এর সাথে থাকার জন্য ধন্যবাদ।'
WHERE template_key = 'invoice_issued' AND channel = 'email' AND locale = 'bn';

UPDATE notification_templates
SET subject = 'পেমেন্ট পাওয়া গেছে - :receipt',
    body = 'প্রিয় :name,\n\nআমরা আপনার :amount পেমেন্ট পেয়েছি। রশিদ: :receipt।\n\nধন্যবাদ।'
WHERE template_key = 'payment_received' AND channel = 'email' AND locale = 'bn';

UPDATE notification_templates
SET subject = 'BOL সংযোগ স্থগিত',
    body = 'প্রিয় :name,\n\nবকেয়া :amount থাকায় আপনার BOL সংযোগ স্থগিত করা হয়েছে। সেবা পুনরায় চালু করতে বকেয়া পরিশোধ করুন।'
WHERE template_key = 'suspended' AND channel = 'email' AND locale = 'bn';

UPDATE notification_templates
SET subject = 'BOL সংযোগ পুনরায় চালু',
    body = 'প্রিয় :name,\n\nআপনার BOL সংযোগ আবার চালু করা হয়েছে।'
WHERE template_key = 'reactivated' AND channel = 'email' AND locale = 'bn';

UPDATE notification_templates
SET body = 'প্রিয় :name, আপনার BOL ইনভয়েস :invoice (:amount) পরিশোধের শেষ তারিখ :due। ধন্যবাদ।'
WHERE template_key = 'invoice_issued' AND channel = 'whatsapp' AND locale = 'bn';

UPDATE notification_templates
SET body = 'প্রিয় :name, আমরা :amount পেয়েছি (রশিদ :receipt)। BOL-এর সাথে থাকার জন্য ধন্যবাদ।'
WHERE template_key = 'payment_received' AND channel = 'whatsapp' AND locale = 'bn';

UPDATE notification_templates
SET body = 'প্রিয় :name, বকেয়া :amount থাকায় আপনার BOL সংযোগ বন্ধ করা হয়েছে।'
WHERE template_key = 'suspended' AND channel = 'whatsapp' AND locale = 'bn';

UPDATE notification_templates
SET body = 'প্রিয় :name, আপনার BOL সংযোগ আবার চালু করা হয়েছে।'
WHERE template_key = 'reactivated' AND channel = 'whatsapp' AND locale = 'bn';
