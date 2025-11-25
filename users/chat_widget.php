<!-- TOMBOL CHAT FLOATING -->
<div class="fixed bottom-6 right-6 z-50 flex flex-col items-end font-sans">
    
    <!-- Jendela Chat (Hidden by default) -->
    <div id="chatWindow" class="hidden bg-white w-80 h-96 rounded-2xl shadow-2xl border border-gray-200 flex-col mb-4 overflow-hidden transition-all transform origin-bottom-right scale-95">
        
        <!-- Header Chat -->
        <div class="bg-coklat-600 p-4 flex items-center justify-between text-white">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center text-coklat-600 font-bold text-sm">M</div>
                <div>
                    <h4 class="font-bold text-sm">Milla (AI Support)</h4>
                    <p class="text-[10px] opacity-90 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 bg-green-400 rounded-full animate-pulse"></span> Online
                    </p>
                </div>
            </div>
            <button onclick="toggleChat()" class="text-white hover:text-gray-200">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Area Pesan -->
        <div id="chatMessages" class="flex-1 p-4 overflow-y-auto bg-gray-50 space-y-3 text-sm">
            <!-- Pesan Pembuka -->
            <div class="flex justify-start">
                <div class="bg-white border border-gray-200 text-gray-700 py-2 px-3 rounded-r-xl rounded-bl-xl shadow-sm max-w-[85%]">
                    Halo! 👋 Saya Milla. Ada yang bisa dibantu soal Kue Soes hari ini?
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <div class="p-3 bg-white border-t border-gray-100">
            <form id="chatForm" class="flex gap-2">
                <input type="text" id="userMsg" placeholder="Tanya stok, harga..." class="w-full text-sm px-3 py-2 bg-gray-100 rounded-full focus:outline-none focus:ring-1 focus:ring-coklat-600 transition" autocomplete="off">
                <button type="submit" class="bg-coklat-600 text-white w-9 h-9 rounded-full flex items-center justify-center hover:bg-coklat-800 transition shadow-md">
                    <i class="bi bi-send-fill text-xs"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Tombol Pemicu -->
    <button onclick="toggleChat()" id="chatTrigger" class="bg-coklat-600 text-white w-14 h-14 rounded-full shadow-lg hover:bg-coklat-800 transition transform hover:scale-110 flex items-center justify-center group">
        <i class="bi bi-chat-dots-fill text-2xl group-hover:animate-bounce"></i>
    </button>

</div>

<script>
    const chatWindow = document.getElementById('chatWindow');
    const chatMessages = document.getElementById('chatMessages');
    const chatForm = document.getElementById('chatForm');
    const userMsgInput = document.getElementById('userMsg');

    function toggleChat() {
        chatWindow.classList.toggle('hidden');
        if (!chatWindow.classList.contains('hidden')) {
            userMsgInput.focus();
        }
    }

    function appendMessage(text, sender) {
        const div = document.createElement('div');
        div.className = sender === 'user' ? 'flex justify-end' : 'flex justify-start';
        
        const bubble = document.createElement('div');
        if (sender === 'user') {
            bubble.className = 'bg-coklat-600 text-white py-2 px-3 rounded-l-xl rounded-br-xl shadow-md max-w-[85%]';
        } else {
            bubble.className = 'bg-white border border-gray-200 text-gray-700 py-2 px-3 rounded-r-xl rounded-bl-xl shadow-sm max-w-[85%]';
        }
        
        // Convert newlines to <br> for bot messages
        bubble.innerHTML = text.replace(/\n/g, '<br>');
        
        div.appendChild(bubble);
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg = userMsgInput.value.trim();
        if (!msg) return;

        // 1. Tampilkan pesan user
        appendMessage(msg, 'user');
        userMsgInput.value = '';

        // 2. Tampilkan indikator mengetik
        const loadingDiv = document.createElement('div');
        loadingDiv.id = 'loadingIndicator';
        loadingDiv.className = 'flex justify-start';
        loadingDiv.innerHTML = `
            <div class="bg-gray-200 text-gray-500 py-2 px-3 rounded-r-xl rounded-bl-xl text-xs italic flex items-center gap-1">
                <span>Milla sedang mengetik</span>
                <span class="animate-bounce">.</span><span class="animate-bounce delay-100">.</span><span class="animate-bounce delay-200">.</span>
            </div>`;
        chatMessages.appendChild(loadingDiv);
        chatMessages.scrollTop = chatMessages.scrollHeight;

        try {
            // 3. Kirim ke Backend API
            const res = await fetch('../api/bot.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: msg })
            });
            
            const data = await res.json();
            
            // 4. Hapus loading & tampilkan balasan
            document.getElementById('loadingIndicator').remove();
            appendMessage(data.reply, 'bot');

        } catch (err) {
            document.getElementById('loadingIndicator').remove();
            appendMessage("Maaf, koneksi terputus.", 'bot');
        }
    });
</script>