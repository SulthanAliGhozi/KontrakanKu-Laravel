<!-- AI Chatbot Floating Widget (SiPalingKontrakan) -->
<script>
window.aiChatWidget = function() {
    return {
        open: false,
        input: '',
        loading: false,
        messages: [
            {
                role: 'model',
                text: 'Halo! Aku **SiPalingKontrakan**, asisten AI cerdas untuk kontrakanmu. 🏡✨\n\nKamu bisa tanya aku tentang:\n- 🧹 **Jadwal & giliran piket hari ini**\n- 📦 **Stok galon, gas, atau token listrik**\n- 💰 **Tagihan split bill & kas kontrakan**\n- 💡 **Aturan rumah & tips hemat anak kos**\n\nAda yang ingin kamu tanyakan?'
            }
        ],
        quickPrompts: [
            'Siapa yang jadwal piket hari ini?',
            'Stok kebutuhan apa yang menipis?',
            'Cek tagihan kas yang belum lunas',
            'Beri tips hemat listrik token kontrakan'
        ],
        init() {
            this.$watch('messages', () => this.scrollToBottom());
        },
        scrollToBottom() {
            this.$nextTick(() => {
                const el = this.$refs.chatContainer;
                if (el) {
                    el.scrollTop = el.scrollHeight;
                    setTimeout(() => { if (el) el.scrollTop = el.scrollHeight + 1000; }, 60);
                    setTimeout(() => { if (el) el.scrollTop = el.scrollHeight + 1000; }, 200);
                }
            });
        },
        formatMarkdown(text) {
            if (!text) return '';
            let escaped = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            
            // 1. Markdown Links [Label]\s*(https://...) - handles single-line and split newlines
            escaped = escaped.replace(/\[([^\]]+)\]\s*\((https?:\/\/[^\s\)]+)\)/g, function(match, label, url) {
                return '<a href="' + url + '" target="_blank" rel="noopener noreferrer" class="font-bold underline text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 inline-flex items-center gap-1 cursor-pointer break-all bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800">' + label + ' ↗</a>';
            });

            // 2. Plain raw URLs (standalone http/https not preceded by href=" or other html attributes)
            escaped = escaped.replace(/(^|[\s\n(])(https?:\/\/[^\s<)]+)/g, function(match, prefix, url) {
                return prefix + '<a href="' + url + '" target="_blank" rel="noopener noreferrer" class="font-bold underline text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 inline-flex items-center gap-1 cursor-pointer break-all">' + url + ' ↗</a>';
            });

            // Bold
            escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold text-zinc-900 dark:text-zinc-100">$1</strong>');
            // Italic
            escaped = escaped.replace(/\*(.*?)\*/g, '<em class="italic">$1</em>');
            // Bullet list lines
            escaped = escaped.replace(/^[\*\-]\s+(.*)$/gm, '<div class="flex items-start gap-1.5 my-1"><span class="text-emerald-500 font-bold shrink-0">•</span><span>$1</span></div>');
            // Numbered list
            escaped = escaped.replace(/^(\d+)\.\s+(.*)$/gm, '<div class="flex items-start gap-1.5 my-1"><span class="font-bold text-zinc-500 shrink-0">$1.</span><span>$2</span></div>');
            // Line breaks
            escaped = escaped.replace(/\n/g, '<br>');
            return escaped;
        },
        async sendMessage(customText = null) {
            const text = (customText || this.input || '').trim();
            if (!text || this.loading) return;

            this.input = '';
            this.messages.push({ role: 'user', text: text });
            this.loading = true;
            this.scrollToBottom();

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/api/chatbot', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ message: text, csrf_token: csrfToken })
                });

                const data = await res.json();
                if (data.success && data.reply) {
                    this.messages.push({
                        role: 'model',
                        text: data.reply,
                        model: data.model || 'gemini'
                    });
                } else {
                    this.messages.push({
                        role: 'model',
                        text: data.reply || data.error || 'Maaf, terjadi kendala saat menghubungi AI. Silakan coba lagi.'
                    });
                }
            } catch (err) {
                this.messages.push({
                    role: 'model',
                    text: 'Maaf, gagal menghubungkan ke server asisten AI. Periksa koneksi internet Anda.'
                });
            } finally {
                this.loading = false;
                this.scrollToBottom();
            }
        },
        async clearChat() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                await fetch('/api/chatbot/clear', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ csrf_token: csrfToken })
                });
            } catch (e) {}

            this.messages = [
                {
                    role: 'model',
                    text: 'Riwayat percakapan telah dibersihkan. Ada yang bisa kubantu lagi seputar kontrakan?'
                }
            ];
        }
    };
};
</script>

<div x-data="aiChatWidget()" class="fixed bottom-5 right-5 z-[90] font-sans antialiased">

    <!-- Floating Toggle Button -->
    <button 
        @click="open = !open; if(open) scrollToBottom();" 
        type="button"
        class="group relative flex items-center gap-2.5 px-4 py-3 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 hover:from-emerald-500 hover:to-teal-600 text-white rounded-full shadow-xl hover:shadow-2xl hover:shadow-emerald-500/25 transform hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/50"
        aria-label="Buka Asisten AI SiPalingKontrakan">
        
        <!-- Online Pulsing Beacon -->
        <span class="relative flex h-3 w-3">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-200 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
        </span>

        <!-- Bot Icon & Label -->
        <svg class="w-5 h-5 transition-transform duration-200 group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 01-6.23-.693L4.2 13.9m15.6 1.4l1.2 4.8a1.5 1.5 0 01-1.455 1.864H4.455a1.5 1.5 0 01-1.455-1.864l1.2-4.8" />
        </svg>

        <span class="font-bold text-sm tracking-wide hidden sm:inline-block">Tanya AI Kontrakan</span>
        
        <!-- Minimize close icon when open -->
        <span x-show="open" x-cloak class="ml-1 text-xs opacity-75 hover:opacity-100">✕</span>
    </button>

    <!-- Floating Chat Box Panel -->
    <div 
        x-show="open" 
        x-cloak 
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="opacity-0 translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-95"
        class="fixed bottom-20 right-4 sm:right-6 w-[360px] sm:w-[420px] max-w-[calc(100vw-2rem)] h-[560px] max-h-[80vh] flex flex-col bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-2xl overflow-hidden z-[95]">

        <!-- Header -->
        <div class="px-4 py-3.5 bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 text-white flex items-center justify-between shrink-0 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/15 backdrop-blur-md flex items-center justify-center font-bold text-lg border border-white/20">
                    🤖
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="font-bold text-sm leading-tight">SiPalingKontrakan AI</h4>
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/30 text-emerald-100 border border-emerald-400/30">Live Gemini</span>
                    </div>
                    <p class="text-[11px] text-emerald-100/90 leading-tight mt-0.5">Asisten Cerdas & Realtime KontrakanKu</p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <!-- Clear Button -->
                <button 
                    @click="if(confirm('Bersihkan riwayat obrolan AI?')) clearChat();" 
                    type="button"
                    title="Bersihkan Percakapan"
                    class="p-1.5 rounded-lg text-emerald-100 hover:text-white hover:bg-white/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
                <!-- Close Button -->
                <button 
                    @click="open = false" 
                    type="button"
                    title="Tutup Chat"
                    class="p-1.5 rounded-lg text-emerald-100 hover:text-white hover:bg-white/10 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Chat Container (Messages) -->
        <div x-ref="chatContainer" class="flex-1 overflow-y-auto p-4 pb-10 space-y-3.5 bg-zinc-50 dark:bg-zinc-950 text-xs sm:text-sm scroll-smooth">
            
            <template x-for="(m, idx) in messages" :key="idx">
                <div :class="m.role === 'user' ? 'flex justify-end' : 'flex justify-start gap-2.5'">
                    
                    <!-- Bot Avatar -->
                    <template x-if="m.role === 'model'">
                        <div class="w-7 h-7 rounded-lg bg-emerald-600/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0 border border-emerald-500/20 mt-0.5">
                            AI
                        </div>
                    </template>

                    <!-- Message Bubble -->
                    <div 
                        :class="m.role === 'user' 
                            ? 'bg-emerald-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 max-w-[85%] shadow-sm leading-relaxed break-words text-xs sm:text-sm' 
                            : 'bg-white dark:bg-zinc-900 border border-zinc-200/90 dark:border-zinc-800 text-zinc-800 dark:text-zinc-200 rounded-2xl rounded-tl-sm px-4 py-3 max-w-[90%] shadow-sm leading-relaxed break-words text-xs sm:text-sm'"
                        x-html="formatMarkdown(m.text)">
                    </div>
                </div>
            </template>

            <!-- Loading Indicator -->
            <div x-show="loading" x-cloak class="flex justify-start gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-emerald-600/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs shrink-0 border border-emerald-500/20 mt-0.5">
                    AI
                </div>
                <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl rounded-tl-sm px-4 py-3 shadow-sm flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-bounce" style="animation-delay: 0ms"></span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-bounce" style="animation-delay: 150ms"></span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-bounce" style="animation-delay: 300ms"></span>
                    <span class="text-xs text-zinc-500 dark:text-zinc-400 ml-1.5 font-medium">Mengetik...</span>
                </div>
            </div>
        </div>

        <!-- Suggestion Chips / Quick Prompts -->
        <div class="px-3 py-2 bg-zinc-100/90 dark:bg-zinc-900/90 border-t border-zinc-200 dark:border-zinc-800 flex items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0">
            <template x-for="(prompt, pIdx) in quickPrompts" :key="pIdx">
                <button 
                    @click="sendMessage(prompt)"
                    :disabled="loading"
                    type="button"
                    class="shrink-0 px-2.5 py-1 text-[11px] font-medium bg-white dark:bg-zinc-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 text-zinc-700 dark:text-zinc-300 hover:text-emerald-600 dark:hover:text-emerald-400 border border-zinc-200 dark:border-zinc-700 rounded-full transition-colors whitespace-nowrap shadow-2xs disabled:opacity-50">
                    <span x-text="prompt"></span>
                </button>
            </template>
        </div>

        <!-- Input Area -->
        <div class="p-3 bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 shrink-0">
            <form @submit.prevent="sendMessage()" class="flex items-center gap-2">
                <input 
                    type="text" 
                    x-model="input" 
                    :disabled="loading"
                    placeholder="Tanya jadwal piket, kas, belanja..." 
                    class="flex-1 bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 transition-all placeholder:text-zinc-400" />
                
                <button 
                    type="submit" 
                    :disabled="loading || !input.trim()"
                    class="p-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 disabled:opacity-40 disabled:cursor-not-allowed text-white shadow-md transition-all shrink-0">
                    <svg class="w-4 h-4 transform rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </button>
            </form>
            <div class="mt-1.5 flex items-center justify-between px-1 text-[10px] text-zinc-400 dark:text-zinc-500">
                <span>Tekan <kbd class="px-1 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 font-mono">Enter</kbd> untuk kirim</span>
                <span>Gemini Multi-Key Failover</span>
            </div>
        </div>
    </div>
</div>
