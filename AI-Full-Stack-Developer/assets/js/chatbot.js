document.addEventListener("DOMContentLoaded", function () {
    const chatbotToggle = document.getElementById("chatbot-toggle");
    const chatbotBox = document.getElementById("chatbot-box");
    const chatbotClose = document.getElementById("chatbot-close");
    const chatbotInput = document.getElementById("chatbot-input");
    const chatbotSend = document.getElementById("chatbot-send");
    const chatbotMessages = document.getElementById("chatbot-messages");

    let conversationHistory = [];

    if (
        !chatbotToggle ||
        !chatbotBox ||
        !chatbotClose ||
        !chatbotInput ||
        !chatbotSend ||
        !chatbotMessages
    ) {
        console.error("Elemen chatbot tidak ditemukan.");
        return;
    }

    chatbotToggle.addEventListener("click", function () {
        chatbotBox.classList.toggle("active");

        if (chatbotBox.classList.contains("active")) {
            chatbotInput.focus();
        }
    });

    chatbotClose.addEventListener("click", function () {
        chatbotBox.classList.remove("active");
    });

    chatbotSend.addEventListener("click", sendMessage);

    chatbotInput.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            sendMessage();
        }
    });

    // Kedua endpoint PHP meneruskan request ke FastAPI AI Baker Old.
    // FastAPI saat ini tidak menerima history; riwayat tetap dipertahankan di UI saja.
    async function requestBot(message, history) {
        const body = JSON.stringify({ message: message });
        const headers = { "Content-Type": "application/json" };

        const parseJson = async (response) => {
            const raw = await response.text();
            try {
                return JSON.parse(raw);
            } catch (error) {
                throw new Error("Server mengirim respons yang tidak dapat dibaca.");
            }
        };

        try {
            const response = await fetch("api/v1/index.php?r=chat", {
                method: "POST",
                headers: headers,
                body: body
            });
            const json = await parseJson(response);

            if (response.ok && json.data && typeof json.data.reply === "string") {
                return {
                    reply: json.data.reply,
                    cards: Array.isArray(json.data.cards) ? json.data.cards : []
                };
            }

            const messageText = (json.error && json.error.message) ||
                (json.error && json.error.detail) ||
                "Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.";
            const error = new Error(messageText);
            error.noFallback = true;
            throw error;
        } catch (error) {
            if (error && error.noFallback) throw error;
            console.warn("BakerBot: REST API utama tidak terjangkau; mencoba endpoint PHP kompatibilitas yang menggunakan FastAPI yang sama.", error);
        }

        const fallbackResponse = await fetch("chatbot-api.php", {
            method: "POST",
            headers: headers,
            body: body
        });
        const fallbackData = await parseJson(fallbackResponse);
        if (!fallbackResponse.ok || fallbackData.error || fallbackData.success === false) {
            throw new Error(fallbackData.error || "Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.");
        }
        return {
            reply: fallbackData.reply,
            cards: Array.isArray(fallbackData.cards) ? fallbackData.cards : []
        };
    }

    async function sendMessage() {
        const message = chatbotInput.value.trim();

        if (!message) {
            return;
        }

        addMessage(message, "user-message");

        const historyToSend = conversationHistory.slice(-10);

        conversationHistory.push({
            role: "user",
            content: message
        });
        hideSuggestions();

        chatbotInput.value = "";
        chatbotSend.disabled = true;
        chatbotInput.disabled = true;

        const loadingElement = addMessage(
            "BakerBot sedang berpikir...",
            "bot-message loading-message"
        );

        try {
            const data = await requestBot(message, historyToSend);

            loadingElement.remove();

            addMessage(data.reply, "bot-message");
            renderCards(data.cards);

            conversationHistory.push({
                role: "assistant",
                content: data.reply
            });
        } catch (error) {
            loadingElement.remove();

            addMessage(
                (error && error.message && error.message !== "Terjadi kesalahan.")
                    ? error.message
                    : "Maaf, chatbot sedang mengalami kendala. Silakan coba lagi.",
                "bot-message"
            );

            console.error("Chatbot error:", error);
        } finally {
            chatbotSend.disabled = false;
            chatbotInput.disabled = false;
            chatbotInput.focus();
        }
    }

    // Tombol saran cepat (hilang setelah pengguna mengetik pertama kali)
    const quickReplies = [
        "Rekomendasikan roti yang tidak terlalu manis",
        "Roti cokelat di bawah 10 ribu",
        "Roti untuk bekal anak",
        "Apa saja menunya?"
    ];
    let suggestionsBox = null;

    function showSuggestions() {
        suggestionsBox = document.createElement("div");
        suggestionsBox.className = "chatbot-suggestions";

        quickReplies.forEach(function (text) {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.textContent = text;
            btn.addEventListener("click", function () {
                chatbotInput.value = text;
                sendMessage();
            });
            suggestionsBox.appendChild(btn);
        });

        chatbotMessages.appendChild(suggestionsBox);
    }

    function hideSuggestions() {
        if (suggestionsBox) {
            suggestionsBox.remove();
            suggestionsBox = null;
        }
    }

    // Kartu roti yang direkomendasikan: nama, harga, alasan, dan tautan ke halaman rasa
    function renderCards(cards) {
        if (!Array.isArray(cards) || cards.length === 0) {
            return;
        }

        const wrap = document.createElement("div");
        wrap.className = "chatbot-cards";

        cards.forEach(function (card) {
            const link = document.createElement("a");
            link.className = "chatbot-card";
            link.href = card.url;

            const title = document.createElement("strong");
            title.textContent = card.name + " · " + card.price_text;

            const reason = document.createElement("span");
            reason.textContent = card.stock > 0 ? card.reason : "Stok sedang habis";

            const cta = document.createElement("em");
            cta.textContent = "Lihat & pesan →";

            link.appendChild(title);
            link.appendChild(reason);
            link.appendChild(cta);
            wrap.appendChild(link);
        });

        chatbotMessages.appendChild(wrap);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    }

    showSuggestions();

    function renderSafeMarkdown(message) {
        const escapeHtml = (text) => {
            return String(text).replace(/[&<>"']/g, (char) => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            })[char]);
        };

        const formatInline = (text) => {
            return escapeHtml(text).replace(
                /\*\*(.+?)\*\*/g,
                "<strong>$1</strong>"
            );
        };

        const lines = String(message || "")
            .replace(/\r\n?/g, "\n")
            .split("\n");

        const output = [];
        let listOpen = false;

        lines.forEach((line) => {
            const bullet = line.match(/^\s*[*-]\s+(.+)$/);

            if (bullet) {
                if (!listOpen) {
                    output.push("<ul>");
                    listOpen = true;
                }

                output.push(`<li>${formatInline(bullet[1])}</li>`);
                return;
            }

            if (listOpen) {
                output.push("</ul>");
                listOpen = false;
            }

            if (line.trim() === "") {
                output.push("<br>");
                return;
            }

            output.push(`<div>${formatInline(line)}</div>`);
        });

        if (listOpen) {
            output.push("</ul>");
        }

        return output.join("");
    }

    function addMessage(message, className) {
        const messageElement = document.createElement("div");

        messageElement.className = className;
        messageElement.innerHTML = renderSafeMarkdown(message);

        chatbotMessages.appendChild(messageElement);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

        return messageElement;
    }
});
