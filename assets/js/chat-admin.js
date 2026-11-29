(function () {
    var root = document.getElementById("gk-admin-chat");
    if (!root) {
        return;
    }

    var csrf = root.getAttribute("data-csrf") || "";
    var pollMs = Math.max(2000, parseInt(root.getAttribute("data-poll") || "2500", 10) || 2500);
    var openId = parseInt(root.getAttribute("data-open-id") || "0", 10) || 0;
    var threadList = root.querySelector("[data-thread-list]");
    var filters = root.querySelector("[data-list-filters]");
    var emptyState = root.querySelector("[data-empty-state]");
    var activeChat = root.querySelector("[data-active-chat]");
    var messageList = root.querySelector("[data-message-list]");
    var form = root.querySelector("[data-send-form]");
    var errorNode = root.querySelector("[data-error]");
    var unreadTotal = root.querySelector("[data-unread-total]");
    var memberName = root.querySelector("[data-member-name]");
    var memberMeta = root.querySelector("[data-member-meta]");
    var memberOnline = root.querySelector("[data-member-online]");
    var toggleStatus = root.querySelector("[data-toggle-status]");
    var backBtn = root.querySelector("[data-back]");
    var activeId = 0;
    var lastId = 0;
    var known = {};
    var timer = null;
    var listTimer = null;
    var stickBottom = true;
    var sending = false;
    var conversationStatus = "open";

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function showError(message) {
        if (!errorNode) {
            return;
        }
        if (!message) {
            errorNode.hidden = true;
            errorNode.textContent = "";
            return;
        }
        errorNode.hidden = false;
        errorNode.textContent = message;
    }

    function nearBottom() {
        if (!messageList) {
            return true;
        }
        return messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 80;
    }

    function scrollToEnd(force) {
        if (!messageList) {
            return;
        }
        if (force || stickBottom) {
            messageList.scrollTop = messageList.scrollHeight;
        }
    }

    function request(url, options) {
        return fetch(url, options).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || (data && data.ok === false)) {
                    var error = new Error((data && data.message) || "Request failed");
                    error.payload = data;
                    throw error;
                }
                return data;
            });
        });
    }

    function setUnreadTotal(count) {
        if (!unreadTotal) {
            return;
        }
        count = Math.max(0, parseInt(count, 10) || 0);
        unreadTotal.textContent = count + " unread";
    }

    function renderMessage(item) {
        if (!messageList || !item || known[item.id]) {
            return;
        }
        known[item.id] = true;
        lastId = Math.max(lastId, parseInt(item.id, 10) || 0);
        var mine = item.sender_type === "admin";
        var bubble = document.createElement("article");
        bubble.className = "gk-chat-bubble " + (mine ? "is-mine" : "is-theirs");
        bubble.setAttribute("data-id", String(item.id));
        bubble.innerHTML =
            "<div>" +
            escapeHtml(item.message || "") +
            "</div><time>" +
            escapeHtml(item.time_label || "") +
            "</time>";
        messageList.appendChild(bubble);
    }

    function renderThreads(rows) {
        if (!threadList) {
            return;
        }
        if (!rows.length) {
            threadList.innerHTML = '<p class="gk-chat-empty">No conversations match this search.</p>';
            return;
        }
        threadList.innerHTML = rows
            .map(function (row) {
                return (
                    '<button type="button" class="gk-admin-thread' +
                    (row.id === activeId ? " is-active" : "") +
                    (row.unread_count > 0 ? " is-unread" : "") +
                    '" data-open="' +
                    row.id +
                    '">' +
                    '<span class="gk-admin-thread-avatar">' +
                    escapeHtml(row.member_initial || "?") +
                    "</span><span><strong>" +
                    escapeHtml(row.member_name || "Member") +
                    "</strong><span>" +
                    escapeHtml(row.last_message || "No messages yet") +
                    "</span></span><span><em>" +
                    escapeHtml(row.time_label || "") +
                    "</em>" +
                    (row.unread_count > 0
                        ? '<span class="gk-admin-unread">' + row.unread_count + "</span>"
                        : "") +
                    "</span></button>"
                );
            })
            .join("");
    }

    function loadList() {
        if (!filters) {
            return;
        }
        var q = filters.querySelector('[name="q"]');
        var unread = filters.querySelector('[name="unread"]');
        var params = new URLSearchParams();
        if (q && q.value.trim()) {
            params.set("q", q.value.trim());
        }
        if (unread && unread.checked) {
            params.set("unread", "1");
        }
        request("ajax/chat-list.php?" + params.toString(), {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        })
            .then(function (data) {
                renderThreads(data.conversations || []);
                if (typeof data.unread_total === "number") {
                    setUnreadTotal(data.unread_total);
                }
            })
            .catch(function () {});
    }

    function applyConversation(conversation) {
        if (!conversation) {
            return;
        }
        conversationStatus = conversation.status || "open";
        if (memberName) {
            memberName.textContent = conversation.member_name || "Member";
        }
        if (memberMeta) {
            memberMeta.textContent =
                (conversation.member_email || "") +
                (conversation.member_phone ? " · " + conversation.member_phone : "");
        }
        if (memberOnline) {
            memberOnline.textContent = conversation.online ? "Online" : "Offline";
            memberOnline.classList.toggle("is-online", !!conversation.online);
        }
        if (toggleStatus) {
            toggleStatus.textContent = conversationStatus === "closed" ? "Reopen chat" : "Close chat";
        }
    }

    function openConversation(id) {
        id = parseInt(id, 10) || 0;
        if (id < 1) {
            return;
        }
        activeId = id;
        lastId = 0;
        known = {};
        showError("");
        root.classList.add("is-open");
        if (emptyState) {
            emptyState.hidden = true;
        }
        if (activeChat) {
            activeChat.hidden = false;
        }
        if (messageList) {
            messageList.innerHTML = '<p class="gk-chat-empty">Loading messages…</p>';
        }
        request("ajax/chat-fetch.php?conversation_id=" + encodeURIComponent(String(id)) + "&after_id=0", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        })
            .then(function (data) {
                if (messageList) {
                    messageList.innerHTML = "";
                }
                applyConversation(data.conversation);
                (data.messages || []).forEach(renderMessage);
                if (messageList && !(data.messages || []).length) {
                    messageList.innerHTML = '<p class="gk-chat-empty">No messages yet. Send the first reply.</p>';
                }
                if (typeof data.unread_total === "number") {
                    setUnreadTotal(data.unread_total);
                }
                scrollToEnd(true);
                loadList();
                startPolling();
            })
            .catch(function (error) {
                showError((error.payload && error.payload.message) || "Could not open the conversation.");
            });
    }

    function pollActive() {
        if (!activeId || document.hidden) {
            return;
        }
        request(
            "ajax/chat-fetch.php?conversation_id=" +
                encodeURIComponent(String(activeId)) +
                "&after_id=" +
                encodeURIComponent(String(lastId)),
            {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
            }
        )
            .then(function (data) {
                stickBottom = nearBottom();
                applyConversation(data.conversation);
                (data.messages || []).forEach(renderMessage);
                if (typeof data.unread_total === "number") {
                    setUnreadTotal(data.unread_total);
                }
                scrollToEnd(false);
            })
            .catch(function () {});
    }

    function startPolling() {
        stopPolling();
        timer = window.setInterval(pollActive, pollMs);
        listTimer = window.setInterval(loadList, pollMs * 2);
    }

    function stopPolling() {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
        if (listTimer) {
            window.clearInterval(listTimer);
            listTimer = null;
        }
    }

    if (threadList) {
        threadList.addEventListener("click", function (event) {
            var button = event.target.closest("[data-open]");
            if (!button) {
                return;
            }
            openConversation(button.getAttribute("data-open"));
        });
    }

    if (filters) {
        filters.addEventListener("submit", function (event) {
            event.preventDefault();
            loadList();
        });
        filters.addEventListener("input", function () {
            loadList();
        });
        filters.addEventListener("change", function () {
            loadList();
        });
    }

    if (messageList) {
        messageList.addEventListener("scroll", function () {
            stickBottom = nearBottom();
        });
    }

    if (backBtn) {
        backBtn.addEventListener("click", function () {
            root.classList.remove("is-open");
            activeId = 0;
            stopPolling();
            if (activeChat) {
                activeChat.hidden = true;
            }
            if (emptyState) {
                emptyState.hidden = false;
            }
            loadList();
            startPolling();
        });
    }

    if (toggleStatus) {
        toggleStatus.addEventListener("click", function () {
            if (!activeId) {
                return;
            }
            var next = conversationStatus === "closed" ? "open" : "closed";
            var body = new FormData();
            body.append("csrf", csrf);
            body.append("conversation_id", String(activeId));
            body.append("status", next);
            request("ajax/chat-status.php", {
                method: "POST",
                credentials: "same-origin",
                body: body,
                headers: { Accept: "application/json" },
            })
                .then(function (data) {
                    conversationStatus = data.status || next;
                    toggleStatus.textContent = conversationStatus === "closed" ? "Reopen chat" : "Close chat";
                    loadList();
                })
                .catch(function (error) {
                    showError((error.payload && error.payload.message) || "Could not update the chat.");
                });
        });
    }

    if (form) {
        var textarea = form.querySelector("textarea");
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            if (!activeId || sending || !textarea) {
                return;
            }
            var message = textarea.value.trim();
            if (!message) {
                return;
            }
            sending = true;
            showError("");
            var body = new FormData();
            body.append("csrf", csrf);
            body.append("conversation_id", String(activeId));
            body.append("message", message);
            request("ajax/chat-send.php", {
                method: "POST",
                credentials: "same-origin",
                body: body,
                headers: { Accept: "application/json" },
            })
                .then(function (data) {
                    textarea.value = "";
                    if (data.item) {
                        stickBottom = true;
                        renderMessage(data.item);
                        scrollToEnd(true);
                    }
                    if (typeof data.unread_total === "number") {
                        setUnreadTotal(data.unread_total);
                    }
                    loadList();
                })
                .catch(function (error) {
                    showError((error.payload && error.payload.message) || "Could not send the reply.");
                })
                .finally(function () {
                    sending = false;
                    textarea.focus();
                });
        });
        if (textarea) {
            textarea.addEventListener("keydown", function (event) {
                if (event.key === "Enter" && !event.shiftKey) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });
        }
    }

    document.addEventListener("visibilitychange", function () {
        if (document.hidden) {
            stopPolling();
        } else {
            loadList();
            if (activeId) {
                pollActive();
            }
            startPolling();
        }
    });

    loadList();
    startPolling();
    if (openId > 0) {
        openConversation(openId);
    }
})();
