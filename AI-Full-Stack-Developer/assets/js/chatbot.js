document.addEventListener("DOMContentLoaded", function () {
    const chatbotToggle = document.getElementById("chatbot-toggle");
    const chatbotBox = document.getElementById("chatbot-box");
    const chatbotClose = document.getElementById("chatbot-close");
    const chatbotInput = document.getElementById("chatbot-input");
    const chatbotSend = document.getElementById("chatbot-send");
    const chatbotMessages = document.getElementById("chatbot-messages");
    const chatbotChannels = document.getElementById("chatbot-channels");

    let conversationHistory = [];

    if (
        !chatbotToggle ||
        !chatbotBox ||
        !chatbotClose ||
        !chatbotInput ||
        !chatbotSend ||
        !chatbotMessages ||
        !chatbotChannels
    ) {
        console.error("Elemen chatbot tidak ditemukan.");
        return;
    }

    if (chatbotChannels.parentElement !== chatbotMessages) {
        console.error("Elemen chatbot-channels harus berada di dalam chatbot-messages.");
        return;
    }

    // Mengambil role pengguna dari data yang dikirimkan oleh index.php.
    // Jika belum login, role otomatis dianggap sebagai guest.
    const userRole = String(
        chatbotBox.dataset.userRole || "guest"
    ).toLowerCase();

    // Membuka dan menutup chatbot.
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

    // Menggulir area percakapan ke bagian paling bawah.
    function scrollMessagesToBottom() {
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    }

    // Semua pesan baru dimasukkan tepat sebelum blok kanal.
    function insertBeforeChannel(element) {
        chatbotMessages.insertBefore(element, chatbotChannels);
        scrollMessagesToBottom();
    }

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

            console.warn(
                "BakerBot: REST API utama tidak terjangkau; mencoba endpoint PHP kompatibilitas yang menggunakan FastAPI yang sama.",
                error
            );
        }

        const fallbackResponse = await fetch("chatbot-api.php", {
            method: "POST",
            headers: headers,
            body: body
        });

        const fallbackData = await parseJson(fallbackResponse);

        if (!fallbackResponse.ok || fallbackData.error || fallbackData.success === false) {
            throw new Error(
                fallbackData.error ||
                "Layanan AI sedang tidak tersedia. Silakan coba lagi nanti."
            );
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

        // Pesan pengguna selalu dimasukkan sebelum blok kanal.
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

            // Jawaban bot dan kartu rekomendasi tetap berada di atas blok kanal.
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

    // Tombol saran cepat.
    // Pada percakapan awal, saran berada di antara pesan sambutan dan blok kanal.
    const quickReplies = [
        "Rekomendasikan roti yang tidak terlalu manis",
        "Roti cokelat di bawah 10 ribu",
        "Roti untuk bekal anak",
        "Apa saja menunya?"
    ];

    let suggestionsBox = null;

    function showSuggestions() {
        if (suggestionsBox) {
            return;
        }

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

        insertBeforeChannel(suggestionsBox);
    }

    function hideSuggestions() {
        if (suggestionsBox) {
            suggestionsBox.remove();
            suggestionsBox = null;
        }
    }

    // Kartu roti yang direkomendasikan: nama, harga, alasan, dan tautan ke halaman rasa.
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
            reason.textContent = card.stock > 0
                ? card.reason
                : "Stok sedang habis";

            const cta = document.createElement("em");
            cta.textContent = "Lihat & pesan →";

            link.appendChild(title);
            link.appendChild(reason);
            link.appendChild(cta);

            wrap.appendChild(link);
        });

        insertBeforeChannel(wrap);
    }

    // Memastikan tautan hanya mengarah ke kanal resmi WhatsApp atau Telegram.
    function getValidBotUrl(rawUrl, allowedHosts) {
        if (typeof rawUrl !== "string" || !rawUrl.trim()) {
            return "";
        }

        try {
            const url = new URL(rawUrl.trim());

            if (
                url.protocol !== "https:" ||
                !allowedHosts.includes(url.hostname.toLowerCase())
            ) {
                return "";
            }

            return url.href;

        } catch (error) {
            return "";
        }
    }

    // Membuat ikon WhatsApp menggunakan SVG.
    function createWhatsappIcon() {
        const svgNamespace = "http://www.w3.org/2000/svg";

        const svg = document.createElementNS(svgNamespace, "svg");

        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("width", "20");
        svg.setAttribute("height", "20");
        svg.setAttribute("fill", "currentColor");
        svg.setAttribute("aria-hidden", "true");

        const path = document.createElementNS(svgNamespace, "path");

        path.setAttribute(
            "d",
            "M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.768.966-.94 1.164-.173.198-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.999-3.648-.235-.374a9.82 9.82 0 01-1.51-5.26c.002-5.44 4.427-9.863 9.872-9.863 2.64.001 5.122 1.03 6.985 2.895a9.825 9.825 0 012.889 6.991c-.002 5.44-4.427 9.863-9.863 9.863m8.413-18.275A11.815 11.815 0 0012.05 0C5.495 0 .16 5.334.157 11.89c-.001 2.096.547 4.142 1.588 5.946L.071 24l6.335-1.662a11.86 11.86 0 005.637 1.435h.005c6.554 0 11.89-5.334 11.893-11.89a11.816 11.816 0 00-3.477-8.373Z"
        );

        svg.appendChild(path);

        return svg;
    }

    // Membuat blok kanal yang selalu menjadi elemen terakhir percakapan.
    function renderChannelLinks() {

        // Kanal WhatsApp dan Telegram tidak ditampilkan untuk Admin/Owner.
        if (userRole === "admin") {
            chatbotChannels.replaceChildren();
            chatbotChannels.hidden = true;
            return;
        }

        // Customer dan Guest tetap dapat melihat pilihan kanal.
        chatbotChannels.hidden = false;

        const whatsappUrl = getValidBotUrl(
            chatbotBox.dataset.whatsappBotUrl,
            ["wa.me", "api.whatsapp.com"]
        );

        const telegramUrl = getValidBotUrl(
            chatbotBox.dataset.telegramBotUrl,
            ["t.me", "telegram.me"]
        );

        // Selama URL bot belum tersedia, arahkan ke situs resmi platform.
        const whatsappDestination = whatsappUrl || "https://www.whatsapp.com/";
        const telegramDestination = telegramUrl || "https://telegram.org/";

        const panel = document.createElement("div");
        panel.className = "chatbot-channel-panel";

        const heading = document.createElement("div");
        heading.className = "chatbot-channel-heading";

        const title = document.createElement("strong");
        title.className = "chatbot-channel-title";
        title.textContent = "BakerBot juga hadir di kanal lain!";

        const toggleButton = document.createElement("button");
        toggleButton.type = "button";
        toggleButton.className = "chatbot-channel-toggle";
        toggleButton.textContent = "Sembunyikan";
        toggleButton.setAttribute("aria-expanded", "true");
        toggleButton.setAttribute(
            "aria-label",
            "Sembunyikan atau tampilkan pilihan kanal"
        );

        const content = document.createElement("div");
        content.className = "chatbot-channel-content";

        const channelList = document.createElement("div");
        channelList.className = "chatbot-channel-links";

        heading.appendChild(title);
        heading.appendChild(toggleButton);

        content.appendChild(channelList);

        panel.appendChild(heading);
        panel.appendChild(content);

        // Kontrol untuk menyembunyikan atau menampilkan kartu kanal.
        toggleButton.addEventListener("click", function () {
            const collapsed = panel.classList.toggle("is-collapsed");

            content.hidden = collapsed;
            toggleButton.textContent = collapsed
                ? "Tampilkan"
                : "Sembunyikan";

            toggleButton.setAttribute(
                "aria-expanded",
                String(!collapsed)
            );

            scrollMessagesToBottom();
        });

        function createChannelLink(url, channel, className, iconElement, isTemporary) {
            const link = document.createElement("a");

            link.className = "chatbot-channel-link " + className;
            link.href = url;
            link.target = "_blank";
            link.rel = "noopener noreferrer";
            link.setAttribute("aria-label", channel);

            if (isTemporary) {
                link.title = channel +
                    " sedang dalam proses integrasi. Untuk sementara, tautan mengarah ke situs resmi platform.";
            }

            const iconWrap = document.createElement("span");
            iconWrap.className = "chatbot-channel-icon";
            iconWrap.setAttribute("aria-hidden", "true");
            iconWrap.appendChild(iconElement);

            const label = document.createElement("span");
            label.textContent = channel;

            link.appendChild(iconWrap);
            link.appendChild(label);

            return link;
        }

        // Kartu WhatsApp dengan logo SVG.
        channelList.appendChild(
            createChannelLink(
                whatsappDestination,
                "WhatsApp Bot",
                "whatsapp",
                createWhatsappIcon(),
                !whatsappUrl
            )
        );

        // Kartu Telegram dengan ikon pesawat kertas.
        const telegramIcon = document.createElement("span");
        telegramIcon.textContent = "➤";

        channelList.appendChild(
            createChannelLink(
                telegramDestination,
                "Telegram Bot",
                "telegram",
                telegramIcon,
                !telegramUrl
            )
        );

        // Wadah kanal tetap menjadi elemen terakhir.
        chatbotChannels.replaceChildren(panel);
    }

    // Markdown aman: mendukung teks tebal dan daftar berpoin.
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

    // Menambahkan pesan baru sebelum blok kanal.
    function addMessage(message, className) {
        const messageElement = document.createElement("div");

        messageElement.className = className;
        messageElement.innerHTML = renderSafeMarkdown(message);

        insertBeforeChannel(messageElement);

        return messageElement;
    }

    // Urutan awal:
    // Pesan sambutan -> saran cepat -> blok kanal.
    renderChannelLinks();
    showSuggestions();
});
