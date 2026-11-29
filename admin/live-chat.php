<?php
require __DIR__ . '/includes/init.php';
gk_admin_begin('live-chat.php');

$openId = (int) ($_GET['id'] ?? 0);
$unreadTotal = gk_chat_unread_for_admin();
gk_admin_open('Live Chat / Member Support', 'chat', [['Shop', 'orders.php'], ['Live Chat', '']]);
?>
<link rel="stylesheet" href="../assets/css/chat.css">
<div class="gk-admin-chat" id="gk-admin-chat" data-open-id="<?php echo $openId; ?>" data-csrf="<?php echo gk_e(gk_csrf_token()); ?>" data-poll="2500">
    <aside class="gk-admin-chat-list">
        <div class="gk-admin-chat-toolbar">
            <div>
                <p class="ap-kicker">Inbox</p>
                <h2>Member conversations</h2>
            </div>
            <span class="gk-admin-chat-total" data-unread-total><?php echo (int) $unreadTotal; ?> unread</span>
        </div>
        <form class="gk-admin-chat-search" data-list-filters>
            <label class="sr-only" for="chat-q">Search members</label>
            <input id="chat-q" type="search" name="q" placeholder="Search name or email" autocomplete="off">
            <label class="gk-admin-chat-unread-filter">
                <input type="checkbox" name="unread" value="1">
                Unread only
            </label>
        </form>
        <div class="gk-admin-chat-threads" data-thread-list>
            <p class="gk-chat-empty">Loading conversations…</p>
        </div>
    </aside>
    <section class="gk-admin-chat-pane" data-chat-pane>
        
        <div class="gk-admin-chat-active" data-active-chat hidden>
            <header class="gk-admin-chat-head">
                <button type="button" class="gk-admin-chat-back" data-back aria-label="Back to conversations"><?php echo gk_admin_icon('out'); ?></button>
                <div>
                    <h2 data-member-name>Member</h2>
                    <p>
                        <span data-member-meta></span>
                        <span class="gk-chat-status" data-member-online>Offline</span>
                    </p>
                </div>
                <div class="gk-admin-chat-actions">
                    <button type="button" class="ap-btn ap-btn-line ap-btn-sm" data-toggle-status>Close chat</button>
                </div>
            </header>
            <div class="gk-chat-stream" data-message-list></div>
            <form class="gk-chat-composer" data-send-form>
                <label class="sr-only" for="admin-chat-message">Message</label>
                <textarea id="admin-chat-message" name="message" rows="2" maxlength="1000" placeholder="Reply to this member…" required></textarea>
                <button class="ap-btn ap-btn-primary" type="submit">Send</button>
            </form>
            <p class="gk-chat-hint">Enter to send · Shift + Enter for a new line</p>
            <p class="gk-chat-error" data-error hidden></p>
        </div>
    </section>
</div>
<script src="../assets/js/chat-admin.js"></script>
<?php gk_admin_close(); ?>
