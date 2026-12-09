<?php
require_once 'includes/config.php';
if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$db = getDB();
$role = $_SESSION['role'] ?? '';

if ($role === 'Client') {
    $my_id = $_SESSION['client_id'];
    $name_col = 'f.freelancer_fullName AS contact_name';
    $id_alias = 'f.freelancer_id AS contact_id';
    $join = "JOIN freelancer f ON f.freelancer_id = m.freelancer_id
             JOIN client c    ON c.client_id     = m.client_id";
    $where = "c.client_id = ?";
    $group = 'f.freelancer_id';
} else {
    $my_id = $_SESSION['freelancer_id'];
    $name_col = "CONCAT(u.user_firstName, ' ', u.user_lastName) AS contact_name";
    $id_alias = 'c.client_id AS contact_id';
    $join = "JOIN freelancer f ON f.freelancer_id = m.freelancer_id
             JOIN client c    ON c.client_id     = m.client_id
             JOIN user u      ON u.user_id        = c.user_id";
    $where = "f.freelancer_id = ?";
    $group = 'c.client_id';
}

$with = $_GET['with'] ?? null;

$conv_sql = "
    SELECT $id_alias, $name_col,
           MAX(m.time) AS last_time,
           SUM(CASE WHEN m.message_isRead = 0 AND m.sender_type != ? THEN 1 ELSE 0 END) AS unread
    FROM message m
    $join
    WHERE $where
    GROUP BY $group
    ORDER BY last_time DESC
";
$cstmt = $db->prepare($conv_sql);
$sender_type = strtolower($role);
$cstmt->bind_param('ss', $sender_type, $my_id);
$cstmt->execute();
$conversations = $cstmt->get_result()->fetch_all(MYSQLI_ASSOC);

$messages = [];
$contact_name = '';
$client_id = $freelancer_id = '';

if ($with) {
    if ($role === 'Client') {
        $client_id = $my_id;
        $freelancer_id = $with;
    } else {
        $client_id = $with;
        $freelancer_id = $my_id;
    }

    if ($role === 'Client') {
        $ns = $db->prepare("SELECT freelancer_fullName FROM freelancer WHERE freelancer_id = ?");
        $ns->bind_param('s', $freelancer_id);
    } else {
        $ns = $db->prepare("SELECT CONCAT(user_firstName,' ',user_lastName) AS freelancer_fullName FROM user u JOIN client c ON c.user_id=u.user_id WHERE c.client_id = ?");
        $ns->bind_param('s', $client_id);
    }
    $ns->execute();
    $nr = $ns->get_result()->fetch_assoc();
    
    $contact_name = ($nr && isset($nr['freelancer_fullName'])) ? $nr['freelancer_fullName'] : 'User';

    $ms = $db->prepare("SELECT * FROM message WHERE client_id = ? AND freelancer_id = ? ORDER BY time ASC");
    $ms->bind_param('ss', $client_id, $freelancer_id);
    $ms->execute();
    $messages = $ms->get_result()->fetch_all(MYSQLI_ASSOC);

    $upd = $db->prepare("UPDATE message SET message_isRead = 1 WHERE client_id = ? AND freelancer_id = ? AND sender_type != ?");
    $stm = strtolower($role);
    $upd->bind_param('sss', $client_id, $freelancer_id, $stm);
    $upd->execute();
}

function isFilePath(string $content): bool {
    return str_starts_with($content, 'FILE:');
}
function getFileMeta(string $content): array {
    $data = substr($content, 5);
    [$path, $orig] = array_pad(explode('|', $data, 2), 2, basename($data));
    return ['path' => $path, 'orig' => $orig];
}
function isImage(string $name): bool {
    return (bool)preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $name);
}

$page_title = 'Messages';
require_once 'includes/header.php';
?>

<div class="chat-layout">
    <aside class="chat-sidebar">
        <div class="chat-sidebar-header">
            <h2><i class="fas fa-comments"></i> Messages</h2>
        </div>    
        <div class="chat-conversations">
            <?php if (empty($conversations)): ?>
                <div class="chat-empty-list">
                    <i class="fas fa-inbox"></i>
                    <p>No conversations yet.</p>
                    <?php if ($role === 'Client'): ?>
                        <a href="<?= BASE_URL ?>/homepage.php" class="btn-sm-purple">Browse Freelancers</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($conversations as $c): ?>
                    <a href="?with=<?= urlencode($c['contact_id']) ?>"
                       class="conv-item <?= ($with === $c['contact_id']) ? 'active' : '' ?>">
                        <div class="conv-avatar"><?= strtoupper(substr($c['contact_name'], 0, 1)) ?></div>
                        <div class="conv-info">
                            <span class="conv-name"><?= sanitize($c['contact_name']) ?></span>
                            <span class="conv-time"><?= date('d M, H:i', strtotime($c['last_time'])) ?></span>
                        </div>
                        <?php if ($c['unread'] > 0): ?>
                            <span class="conv-badge"><?= (int)$c['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <main class="chat-main">
        <?php if ($with && $contact_name): ?>
            <div class="chat-header">
                <div class="chat-header-avatar"><?= strtoupper(substr($contact_name, 0, 1)) ?></div>
                <div class="chat-header-info">
                    <h3><?= sanitize($contact_name) ?></h3>
                    <span class="chat-status">Active</span>
                </div>
            </div>

            <div class="chat-messages" id="chatMessages">
                <?php foreach ($messages as $msg):
                    $is_mine = ($msg['sender_type'] === strtolower($role));
                    $side    = $is_mine ? 'mine' : 'theirs';
                    $content = $msg['message_content'];
                ?>
                    <div class="msg-row <?= $side ?>" data-mid="<?= sanitize($msg['message_id']) ?>">
                        <?php if (!$is_mine): ?>
                            <div class="msg-avatar"><?= strtoupper(substr($contact_name, 0, 1)) ?></div>
                        <?php endif; ?>
                        <div class="msg-bubble <?= $side ?>">
                            <?php if (isFilePath($content)):
                                $fm = getFileMeta($content);
                            ?>
                                <?php if (isImage($fm['orig'])): ?>
                                    <a href="<?= BASE_URL ?>/<?= htmlspecialchars($fm['path']) ?>" target="_blank" class="msg-img-wrap">
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($fm['path']) ?>" alt="<?= htmlspecialchars($fm['orig']) ?>">
                                    </a>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/<?= htmlspecialchars($fm['path']) ?>" target="_blank" download class="msg-file-attach">
                                        <i class="fas fa-file-alt"></i>
                                        <span><?= htmlspecialchars($fm['orig']) ?></span>
                                        <i class="fas fa-download msg-dl-icon"></i>
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= nl2br(sanitize($content)) ?>
                            <?php endif; ?>
                            <span class="msg-time"><?= date('H:i', strtotime($msg['time'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($messages)): ?>
                    <div class="chat-start-hint">
                        <i class="fas fa-paper-plane"></i>
                        <p>Say hello to <?= sanitize($contact_name) ?>!</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chat-file-preview" id="filePreview" style="display:none;">
                <div class="cfp-inner">
                    <div class="cfp-icon"><i class="fas fa-file" id="cfpIcon"></i></div>
                    <span class="cfp-name" id="cfpName"></span>
                    <span class="cfp-size" id="cfpSize"></span>
                    <button type="button" class="cfp-remove" id="cfpRemove" title="Remove"><i class="fas fa-times"></i></button>
                </div>
            </div>

            <form class="chat-input-bar" id="chatForm" enctype="multipart/form-data">
                <input type="hidden" name="client_id"     value="<?= htmlspecialchars($client_id) ?>">
                <input type="hidden" name="freelancer_id" value="<?= htmlspecialchars($freelancer_id) ?>">
                                <input type="file"   name="attachment"    id="fileInput"
                       accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar"
                       style="display:none;">

                <button type="button" class="chat-attach-btn" id="attachBtn" title="Attach file or image">
                    <i class="fas fa-paperclip"></i>
                </button>

                <textarea name="message" id="msgInput" placeholder="Type a message…" rows="1"></textarea>

                <button type="submit" class="chat-send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>

        <?php else: ?>
            <div class="chat-no-selection">
                <div class="chat-no-selection-inner">
                    <i class="fas fa-comments fa-3x"></i>
                    <h3>Your Messages</h3>
                    <p>Select a conversation from the left to start chatting.</p>
                    <?php if ($role === 'Client'): ?>
                        <a href="<?= BASE_URL ?>/homepage.php" class="btn-purple">Find a Freelancer</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
const BASE_URL     = '<?= BASE_URL ?>';
const chatMessages = document.getElementById('chatMessages');
const chatForm     = document.getElementById('chatForm');
const msgInput     = document.getElementById('msgInput');
const fileInput    = document.getElementById('fileInput');
const attachBtn    = document.getElementById('attachBtn');
const filePreview  = document.getElementById('filePreview');
const cfpName      = document.getElementById('cfpName');
const cfpSize      = document.getElementById('cfpSize');
const cfpIcon      = document.getElementById('cfpIcon');
const cfpRemove    = document.getElementById('cfpRemove');

function scrollBottom() {
    if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
}
scrollBottom();

if (msgInput) {
    msgInput.addEventListener('input', () => {
        msgInput.style.height = 'auto';
        msgInput.style.height = Math.min(msgInput.scrollHeight, 120) + 'px';
    });
    msgInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            chatForm.dispatchEvent(new Event('submit'));
        }
    });
}

if (attachBtn) {
    attachBtn.addEventListener('click', () => fileInput && fileInput.click());
}

const IMAGE_EXTS = /\.(jpg|jpeg|png|gif|webp)$/i;
const FILE_ICONS = {
    pdf:  'fa-file-pdf',
    doc:  'fa-file-word', docx: 'fa-file-word',
    xls:  'fa-file-excel',xlsx: 'fa-file-excel',
    ppt:  'fa-file-powerpoint',pptx:'fa-file-powerpoint',
    zip:  'fa-file-archive',rar: 'fa-file-archive',
    txt:  'fa-file-alt',
};

function getIcon(name) {
    const ext = name.split('.').pop().toLowerCase();
    return FILE_ICONS[ext] || 'fa-file-alt';
}
function fmtSize(bytes) {
    if (bytes < 1024)       return bytes + ' B';
    if (bytes < 1048576)    return (bytes/1024).toFixed(1) + ' KB';
    return (bytes/1048576).toFixed(1) + ' MB';
}

if (fileInput) {
    fileInput.addEventListener('change', () => {
        const f = fileInput.files[0];
        if (!f) return;
        const isImg = IMAGE_EXTS.test(f.name);
        cfpName.textContent = f.name;
        cfpSize.textContent = fmtSize(f.size);
        cfpIcon.className   = 'fas ' + (isImg ? 'fa-image' : getIcon(f.name));
        if (isImg) cfpIcon.style.color = 'var(--purple)';
        filePreview.style.display = 'flex';
        attachBtn.classList.add('has-file');
    });
}

if (cfpRemove) {
    cfpRemove.addEventListener('click', () => {
        fileInput.value = '';
        filePreview.style.display = 'none';
        attachBtn.classList.remove('has-file');
    });
}

if (chatMessages) {
    chatMessages.addEventListener('dragover', (e) => {
        e.preventDefault();
        chatMessages.classList.add('drag-over');
    });
    chatMessages.addEventListener('dragleave', () => chatMessages.classList.remove('drag-over'));
    chatMessages.addEventListener('drop', (e) => {
        e.preventDefault();
        chatMessages.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file && fileInput) {
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
}

if (chatForm) {
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg  = msgInput ? msgInput.value.trim() : '';
        const file = fileInput ? fileInput.files[0] : null;
        if (!msg && !file) return;

        const sendBtn = document.getElementById('sendBtn');
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        const fd = new FormData(chatForm);
        fd.append('action', file ? 'send_file' : 'send');

        try {
            const res  = await fetch(BASE_URL + '/conversation_messages.php', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                (data.messages || [data.message]).forEach(m => appendMessage(m, true));
                lastId = data.message.message_id;
                if (msgInput) { msgInput.value = ''; msgInput.style.height = 'auto'; }
                if (fileInput) { fileInput.value = ''; }
                if (filePreview) filePreview.style.display = 'none';
                if (attachBtn) attachBtn.classList.remove('has-file');
                scrollBottom();
            } else {
                alert(data.error || 'Failed to send.');
            }
        } catch(err) {
            alert('Network error. Please try again.');
        }

        sendBtn.disabled = false;
        sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
    });
}

function renderBubbleContent(msg) {
    if (msg.is_file) {
        if (msg.is_image) {
            return `<a href="${BASE_URL}/${escapeHtml(msg.file_path)}" target="_blank" class="msg-img-wrap">
                        <img src="${BASE_URL}/${escapeHtml(msg.file_path)}" alt="${escapeHtml(msg.file_orig)}">
                    </a>`;
        } else {
            const icon = getIcon(msg.file_orig);
            return `<a href="${BASE_URL}/${escapeHtml(msg.file_path)}" target="_blank" download class="msg-file-attach">
                        <i class="fas ${icon}"></i>
                        <span>${escapeHtml(msg.file_orig)}</span>
                        <i class="fas fa-download msg-dl-icon"></i>
                    </a>`;
        }
    }
    return escapeHtml(msg.message_content).replace(/\n/g, '<br>');
}

<?php if ($with && $contact_name):
    $last_msg = end($messages);
?>
const MY_SENDER_TYPE  = <?= json_encode(strtolower($role)) ?>;
const AVATAR_LETTER   = <?= json_encode(strtoupper(substr($contact_name, 0, 1))) ?>;
const CHAT_CLIENT_ID  = <?= json_encode($client_id) ?>;
const CHAT_FREELANCER = <?= json_encode($freelancer_id) ?>;
var lastId = <?= json_encode($last_msg ? $last_msg['message_id'] : '') ?>;

// Polls even when the conversation starts empty, so replies show up without a reload
async function pollMessages() {
    const fd = new FormData();
    fd.append('action',        'poll');
    fd.append('client_id',     CHAT_CLIENT_ID);
    fd.append('freelancer_id', CHAT_FREELANCER);
    fd.append('last_id',       lastId || '');
    try {
        const res  = await fetch(BASE_URL + '/conversation_messages.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.messages && data.messages.length > 0) {
            data.messages.forEach(m => {
                if (!document.querySelector('[data-mid="' + m.message_id + '"]')) {
                    appendMessage(m, m.sender_type === MY_SENDER_TYPE);
                }
            });
            lastId = data.messages[data.messages.length - 1].message_id;
            scrollBottom();
        }
    } catch(e) {}
}
setInterval(pollMessages, 3000);
<?php endif; ?>

function appendMessage(msg, isMine) {
    const hint = chatMessages && chatMessages.querySelector('.chat-start-hint');
    if (hint) hint.remove();

    const row    = document.createElement('div');
    row.className = 'msg-row ' + (isMine ? 'mine' : 'theirs');
    if (msg.message_id) row.dataset.mid = msg.message_id;

    if (!isMine) {
        const av = document.createElement('div');
        av.className   = 'msg-avatar';
        av.textContent = typeof AVATAR_LETTER !== 'undefined' ? AVATAR_LETTER : '?';
        row.appendChild(av);
    }

    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble ' + (isMine ? 'mine' : 'theirs');
    bubble.innerHTML = renderBubbleContent(msg)
        + `<span class="msg-time">${escapeHtml(msg.time)}</span>`;
    row.appendChild(bubble);
    chatMessages.appendChild(row);
}

function escapeHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str)));
    return d.innerHTML;
}
</script>

<?php require_once 'includes/footer.php'; ?>