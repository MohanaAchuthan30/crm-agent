<?php
if (!defined('ABSPATH')) exit;

function crma119_privacy_email($email) {
    if (!is_string($email)) return '';
    $email = strtolower(trim($email));
    return strlen($email) <= 254 && is_email($email) ? $email : '';
}

function crma119_privacy_item($group, $id, $fields) {
    $data = [];
    foreach ($fields as $name => $value) {
        $data[] = ['name' => $name, 'value' => is_scalar($value) ? (string) $value : ''];
    }
    return ['group_id' => 'crm-agent-' . $group, 'group_label' => 'CRM Agent: ' . ucfirst($group),
        'item_id' => 'crma-' . $group . '-' . (int) $id, 'data' => $data];
}

/** WordPress verified privacy requests identify the person by email, not WP user ID. */
function crma119_privacy_export($email, $page = 1) {
    global $wpdb;
    $email = crma119_privacy_email($email);
    if (!$email || !crma_ready()) return ['data' => [], 'done' => true];
    $customer = $wpdb->get_row($wpdb->prepare('SELECT id,details,created FROM ' . crma_table('customers') . ' WHERE email_hash=%s', crma_hash($email)), ARRAY_A);
    if (!$customer) return ['data' => [], 'done' => true];
    $id = (int) $customer['id']; $page = max(1, (int) $page);
    $offset = ($page - 1) * 50; $items = []; $done = true;
    if ($page === 1) {
        $details = json_decode(crma_decrypt($customer['details']), true);
        $items[] = crma119_privacy_item('profile', $id, [
            'Email' => $email, 'Name' => $details['name'] ?? '', 'Phone' => $details['phone'] ?? '',
            'Created (UTC)' => gmdate('c', (int) $customer['created']),
        ]);
    }
    // Explicit column lists exclude credentials, token hashes and request keys.
    $sets = [
        'messages' => ['id,role,body,created', ['body']],
        'requirements' => ['id,details,created', ['details']],
        'quotes' => ['id,scope,amount,status,created,expires', []],
        'projects' => ['id,quote_id,title,status', []],
        'payments' => ['id,quote_id,receipt,amount,order_id,payment_id,status,created,updated', []],
        'events' => ['id,name,created', []],
        'gaps' => ['id,topic', []],
    ];
    foreach ($sets as $name => [$columns, $encrypted]) {
        $table = crma_table($name);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT $columns FROM $table WHERE customer=%d ORDER BY id LIMIT 51 OFFSET %d", $id, $offset), ARRAY_A);
        if (!is_array($rows)) throw new RuntimeException('CRM personal data export failed.');
        if (count($rows) > 50) { $done = false; array_pop($rows); }
        foreach ($rows as $row) {
            $rowid = $row['id']; unset($row['id']);
            foreach ($encrypted as $field) $row[$field] = crma_decrypt($row[$field]);
            foreach (['created','updated','expires'] as $field) if (isset($row[$field])) $row[$field] = (int) $row[$field] > 0 ? gmdate('c', (int) $row[$field]) : '';
            $items[] = crma119_privacy_item($name, $rowid, $row);
        }
    }
    // Consent evidence follows customer-linked sessions, including expired sessions in history.
    $consents = crma_table('consents'); $events = crma_table('events'); $sessions = crma_table('sessions'); $messages = crma_table('messages');
    $rows = $wpdb->get_results($wpdb->prepare("SELECT c.id,c.policy,c.created FROM $consents c WHERE EXISTS (SELECT 1 FROM $events e WHERE e.session_id=c.session_id AND e.customer=%d) OR EXISTS (SELECT 1 FROM $sessions s WHERE s.id=c.session_id AND s.customer=%d) OR EXISTS (SELECT 1 FROM $messages m WHERE m.session_id=c.session_id AND m.customer=%d) ORDER BY c.id LIMIT 51 OFFSET %d", $id, $id, $id, $offset), ARRAY_A);
    if (!is_array($rows)) throw new RuntimeException('CRM consent export failed.');
    if (count($rows) > 50) { $done = false; array_pop($rows); }
    foreach ($rows as $row) $items[] = crma119_privacy_item('consents', $row['id'], ['Policy' => $row['policy'], 'Created (UTC)' => gmdate('c', (int) $row['created'])]);
    return ['data' => $items, 'done' => $done];
}

function crma119_privacy_erase($email, $page = 1) {
    global $wpdb;
    $result = ['items_removed' => false, 'items_retained' => false, 'messages' => [], 'done' => true];
    $email = crma119_privacy_email($email);
    if (!$email) return $result;
    if (!crma_ready() || get_option('crma_enabled', '0') === '1' || get_option('crma_test_checkout', '0') === '1') {
        $result['items_retained'] = true;
        $result['messages'][] = 'CRM records were not altered. Disable CRM widgets and test checkout, finish pending work, and retry.';
        return $result;
    }
    $hash = crma_hash($email); $customers = crma_table('customers');
    if ($wpdb->query('START TRANSACTION') === false) {
        $result['items_retained'] = true; $result['messages'][] = 'CRM erasure could not start; retry.'; return $result;
    }
    try {
        $customer = $wpdb->get_row($wpdb->prepare("SELECT id FROM $customers WHERE email_hash=%s FOR UPDATE", $hash));
        if ($wpdb->last_error) throw new RuntimeException('Lookup');
        $removed = 0;
        if ($customer) {
            $id = (int) $customer->id;
            // Retain identity and commercial records if any quote, payment or project exists.
            $retain = false;
            foreach (['quotes','payments','projects'] as $name) {
                $exists = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . crma_table($name) . ' WHERE customer=%d LIMIT 1', $id));
                if ($wpdb->last_error) throw new RuntimeException('Retention lookup');
                if ($exists) $retain = true;
            }
            $sessions = crma_table('sessions'); $events = crma_table('events'); $messages = crma_table('messages'); $consents = crma_table('consents'); $otp = crma_table('otp');
            // Remove consents and OTPs before removing the linkage rows.
            $queries = [
                $wpdb->prepare("DELETE FROM $consents WHERE session_id IN (SELECT session_id FROM $events WHERE customer=%d) OR session_id IN (SELECT session_id FROM $messages WHERE customer=%d) OR session_id IN (SELECT id FROM $sessions WHERE customer=%d)", $id,$id,$id),
                $wpdb->prepare("DELETE o FROM $otp o INNER JOIN $sessions s ON s.id=o.session_id WHERE s.customer=%d", $id),
            ];
            foreach ($queries as $sql) {
                $count = $wpdb->query($sql); if ($count === false) throw new RuntimeException('Delete linkage'); $removed += $count;
            }
            foreach (['messages','requirements','gaps','events','sessions'] as $name) {
                $count = $wpdb->delete(crma_table($name), ['customer' => $id], ['%d']);
                if ($count === false) throw new RuntimeException('Delete personal data'); $removed += $count;
            }
            if (!$retain) {
                $count = $wpdb->delete($customers, ['id' => $id], ['%d']);
                if ($count === false) throw new RuntimeException('Delete customer'); $removed += $count;
            } else {
                $result['items_retained'] = true;
                $result['messages'][] = 'CRM quotation/payment/project records and associated customer identity were retained for contractual and payment reconciliation. The owner must review applicable retention obligations before removing them.';
            }
        }
        $count = $wpdb->delete(crma_table('otp'), ['email_hash' => $hash], ['%s']);
        if ($count === false) throw new RuntimeException('Delete OTP'); $removed += $count;
        if ($wpdb->query('COMMIT') === false) throw new RuntimeException('Commit');
        $result['items_removed'] = $removed > 0;
        return $result;
    } catch (Throwable $error) {
        $wpdb->query('ROLLBACK');
        return ['items_removed' => false, 'items_retained' => true, 'messages' => ['CRM erasure failed; no successful deletion was reported. Retry after reviewing the site database.'], 'done' => true];
    }
}

add_filter('wp_privacy_personal_data_exporters', function ($items) {
    $items['crm-agent'] = ['exporter_friendly_name' => 'CRM Agent', 'callback' => 'crma119_privacy_export'];
    return $items;
});
add_filter('wp_privacy_personal_data_erasers', function ($items) {
    $items['crm-agent'] = ['eraser_friendly_name' => 'CRM Agent', 'callback' => 'crma119_privacy_erase'];
    return $items;
});

add_action('admin_init', function () {
    if (!function_exists('wp_add_privacy_policy_content')) return;
    wp_add_privacy_policy_content('CRM Agent', 'CRM Agent stores consultation messages, privacy acknowledgement records and enquiry records. The widget records the privacy notice continuation action when a visitor sends a message or chooses a consultation action. Email verification codes are handled separately from AI conversation. Names and businesses voluntarily shared during consultation can be displayed to authorised administrators as unverified conversation labels. Verified customers can request export or erasure via WordPress privacy tools. Business quotation, payment and project records may be retained for owner review. Optional external AI providers process service questions, redacted recent conversation messages, voluntarily shared names and business names, and approved knowledge (including passage previews for larger collections) when activated and consented to. Visitors can choose forms only without conversational processing. Private documents are excluded unless specifically approved for AI. If Turnstile is enabled, Cloudflare processes a security challenge during email verification.');
});
