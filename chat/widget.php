<?php
$gkChatMember = function_exists('gk_current_member') ? gk_current_member() : null;
$gkChatLoggedIn = is_array($gkChatMember);
$gkChatUnread = $gkChatLoggedIn ? gk_chat_unread_for_member((int) $gkChatMember['id']) : 0;
$gkChatReturn = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$query = $_SERVER['QUERY_STRING'] ?? '';
if ($query !== '' && preg_match('/^[a-zA-Z0-9_\-=&%\.\+]+$/', $query)) {
    $gkChatReturn .= '?' . $query;
}
if (!preg_match('/^[a-z0-9\-]+\.php(\?[a-zA-Z0-9_\-=&%\.\+]*)?$/', $gkChatReturn)) {
    $gkChatReturn = 'index.php';
}
$gkChatLogin = 'login.php?return=' . rawurlencode($gkChatReturn);
?>
<link rel="stylesheet" href="assets/css/chat.css">
<div class="gk-chat-root"
     id="gk-chat-root"
     data-logged-in="<?php echo $gkChatLoggedIn ? '1' : '0'; ?>"
     data-login="<?php echo gk_e($gkChatLogin); ?>"
     data-csrf="<?php echo gk_e(gk_csrf_token()); ?>"
     data-poll="2500"
     data-unread="<?php echo (int) $gkChatUnread; ?>">
    <button type="button" class="gk-chat-launcher" data-chat-toggle aria-expanded="false" aria-controls="gk-chat-panel">
        <span class="gk-chat-launcher-icon" aria-hidden="true"><?php echo gk_icon('mail'); ?></span>
        <span class="sr-only">Open GreenKart Support chat</span>
        <em class="gk-chat-badge" data-chat-badge<?php echo $gkChatUnread > 0 ? '' : ' hidden'; ?>><?php echo (int) $gkChatUnread; ?></em>
    </button>
    <section class="gk-chat-panel" id="gk-chat-panel" data-chat-panel hidden>
        <header class="gk-chat-head">
            <div>
                <p class="gk-chat-kicker">GreenKart Support</p>
                <p class="gk-chat-status" data-support-status><?php echo $gkChatLoggedIn ? 'Connecting…' : 'Sign in to chat'; ?></p>
            </div>
            <button type="button" class="gk-chat-close" data-chat-close aria-label="Close chat">×</button>
        </header>
        <?php if (!$gkChatLoggedIn): ?>
            <div class="gk-chat-guest">
                <p>Sign in with your GreenKart account to ask about plants, orders, delivery, or payments.</p>
                <a class="btn-solid" href="<?php echo gk_e($gkChatLogin); ?>">Sign in to chat</a>
            </div>
        <?php else: ?>
            <div class="gk-chat-stream" data-message-list>
                <p class="gk-chat-empty">Say hello to start a conversation with the nursery.</p>
            </div>
            <form class="gk-chat-composer" data-send-form>
                <label class="sr-only" for="gk-chat-message">Message</label>
                <textarea id="gk-chat-message" name="message" rows="2" maxlength="1000" placeholder="Type your message…" required></textarea>
                <button class="btn-solid" type="submit">Send</button>
            </form>
            <p class="gk-chat-hint">Enter to send · Shift + Enter for a new line</p>
            <p class="gk-chat-error" data-error hidden></p>
        <?php endif; ?>
    </section>
</div>
<script src="assets/js/chat.js"></script>
