(function () {
    var root = document.getElementById("gk-chat-root");
    if (!root) {
        return;
    }

    var loggedIn = root.getAttribute("data-logged-in") === "1";
    var loginUrl = root.getAttribute("data-login") || "login.php";
    var csrf = root.getAttribute("data-csrf") || "";
    var pollMs = Math.max(2000, parseInt(root.getAttribute("data-poll") || "2500", 10) || 2500);
    var panel = root.querySelector("[data-chat-panel]");
    var toggle = root.querySelector("[data-chat-toggle]");
    var closeBtn = root.querySelector("[data-chat-close]");
    var badge = root.querySelector("[data-chat-badge]");
    var list = root.querySelector("[data-message-list]");
    var form = root.querySelector("[data-send-form]");
    var statusNode = root.querySelector("[data-support-status]");
    var errorNode = root.querySelector("[data-error]");
    var lastId = 0;
    var timer = null;
    var sending = false;
    var stickBottom = true;
    var known = {};

    function setBadge(count) {
        count = Math.max(0, parseInt(count, 10) || 0);
        root.setAttribute("data-unread", String(count));
        if (!badge) {
            return;
        }
        if (count > 0) {
            badge.hidden = false;
            badge.textContent = String(count);
        } else {
            badge.hidden = true;
        }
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

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function nearBottom() {
        if (!list) {
            return true;
        }
        return list.scrollHeight - list.scrollTop - list.clientHeight < 80;
    }

    function scrollToEnd(force) {
        if (!list) {
            return;
        }
        if (force || stickBottom) {
            list.scrollTop = list.scrollHeight;
        }
    }

    function renderMessage(item) {
        if (!list || !item || known[item.id]) {
            return;
        }
        known[item.id] = true;
        lastId = Math.max(lastId, parseInt(item.id, 10) || 0);
        var empty = list.querySelector(".gk-chat-empty");
        if (empty) {
            empty.remove();
        }
        var mine = item.sender_type === "member";
        var bubble = document.createElement("article");
        bubble.className = "gk-chat-bubble " + (mine ? "is-mine" : "is-theirs");
        bubble.setAttribute("data-id", String(item.id));
        bubble.innerHTML =
            "<div>" +
            escapeHtml(item.message || "") +
            "</div><time>" +
            escapeHtml(item.time_label || "") +
            "</time>";
        list.appendChild(bubble);
    }

    function applySupport(conversation) {
        if (!statusNode || !conversation) {
            return;
        }
        statusNode.textContent = conversation.support_label || "We usually reply soon";
        statusNode.classList.toggle("is-online", !!conversation.support_online);
    }

    function request(url, options) {
        return fetch(url, options).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || (data && data.ok === false && data.auth === false)) {
                    var error = new Error((data && data.message) || "Request failed");
                    error.auth = !!(data && data.auth === false);
                    error.payload = data;
                    throw error;
                }
                return data;
            });
        });
    }

    function poll() {
        if (!loggedIn || document.hidden || !panel || panel.hidden) {
            return;
        }
        request("chat/fetch.php?after_id=" + encodeURIComponent(String(lastId)), {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        })
            .then(function (data) {
                stickBottom = nearBottom();
                (data.messages || []).forEach(renderMessage);
                applySupport(data.conversation);
                if (typeof data.unread === "number") {
                    setBadge(data.unread);
                }
                scrollToEnd(false);
            })
            .catch(function () {});
    }

    function startPolling() {
        stopPolling();
        if (!loggedIn) {
            return;
        }
        timer = window.setInterval(poll, pollMs);
    }

    function stopPolling() {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    function openPanel() {
        if (!loggedIn) {
            window.location.href = loginUrl;
            return;
        }
        if (!panel) {
            return;
        }
        panel.hidden = false;
        if (toggle) {
            toggle.setAttribute("aria-expanded", "true");
        }
        stickBottom = true;
        request("chat/start.php", {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        })
            .then(function (data) {
                known = {};
                lastId = 0;
                if (list) {
                    list.innerHTML = "";
                }
                (data.messages || []).forEach(renderMessage);
                if (list && !(data.messages || []).length) {
                    list.innerHTML = '<p class="gk-chat-empty">Say hello to start a conversation with the nursery.</p>';
                }
                applySupport(data.conversation);
                if (typeof data.unread === "number") {
                    setBadge(data.unread);
                }
                scrollToEnd(true);
                startPolling();
            })
            .catch(function (error) {
                if (error.auth) {
                    window.location.href = loginUrl;
                    return;
                }
                showError((error.payload && error.payload.message) || "Could not open chat.");
            });
    }

    function closePanel() {
        if (!panel) {
            return;
        }
        panel.hidden = true;
        if (toggle) {
            toggle.setAttribute("aria-expanded", "false");
        }
        stopPolling();
    }

    if (toggle) {
        toggle.addEventListener("click", function () {
            if (!panel || panel.hidden) {
                openPanel();
            } else {
                closePanel();
            }
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener("click", closePanel);
    }

    if (list) {
        list.addEventListener("scroll", function () {
            stickBottom = nearBottom();
        });
    }

    if (form) {
        var textarea = form.querySelector("textarea");
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            if (!loggedIn || sending || !textarea) {
                return;
            }
            var message = textarea.value.trim();
            if (!message) {
                return;
            }
            sending = true;
            showError("");
            form.classList.add("gk-chat-loading");
            var body = new FormData();
            body.append("csrf", csrf);
            body.append("message", message);
            request("chat/send.php", {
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
                    if (typeof data.unread === "number") {
                        setBadge(data.unread);
                    }
                })
                .catch(function (error) {
                    showError((error.payload && error.payload.message) || "Could not send the message.");
                })
                .finally(function () {
                    sending = false;
                    form.classList.remove("gk-chat-loading");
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
        } else if (panel && !panel.hidden) {
            poll();
            startPolling();
        } else if (loggedIn) {
            request("chat/unread.php", {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
            })
                .then(function (data) {
                    if (typeof data.unread === "number") {
                        setBadge(data.unread);
                    }
                })
                .catch(function () {});
        }
    });

    setBadge(root.getAttribute("data-unread") || "0");
})();
