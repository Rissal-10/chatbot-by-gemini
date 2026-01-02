<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chatbot AI - Gemini</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Markdown Parser -->
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <style>
        .chat-container {
            height: calc(100vh - 200px);
        }
        .typing-indicator span {
            animation: typing 1.4s infinite;
            animation-fill-mode: both;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typing {
            0% { opacity: 0.4; }
            20% { opacity: 1; }
            100% { opacity: 0.4; }
        }
        .message-content pre {
            background-color: #1f2937;
            padding: 1rem;
            border-radius: 0.5rem;
            overflow-x: auto;
            margin: 0.5rem 0;
        }
        .message-content code {
            background-color: #374151;
            padding: 0.125rem 0.375rem;
            border-radius: 0.25rem;
            font-size: 0.875rem;
        }
        .message-content pre code {
            background-color: transparent;
            padding: 0;
        }
        .message-content ul, .message-content ol {
            margin-left: 1.5rem;
            margin-top: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .message-content ul { list-style-type: disc; }
        .message-content ol { list-style-type: decimal; }
        .message-content p { margin-bottom: 0.5rem; }
    </style>
</head>
<body class="bg-gray-900 text-white">
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-gray-800 border-b border-gray-700 px-6 py-4">
            <div class="max-w-4xl mx-auto flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center">
                        <i class="fas fa-robot text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold">Chatbot AI</h1>
                        <p class="text-xs text-gray-400">Powered by Gemini</p>
                    </div>
                </div>
                <button onclick="clearChat()" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-trash-alt"></i>
                    <span class="ml-2 text-sm">Clear Chat</span>
                </button>
            </div>
        </header>

        <!-- Chat Container -->
        <main class="flex-1 overflow-hidden">
            <div class="max-w-4xl mx-auto h-full flex flex-col p-4">
                <!-- Messages -->
                <div id="chat-messages" class="chat-container overflow-y-auto space-y-4 pr-2">
                    <!-- Welcome Message -->
                    <div class="flex items-start space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-robot text-white text-sm"></i>
                        </div>
                        <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3 max-w-[80%]">
                            <p class="text-gray-200">Halo! 👋 Saya adalah AI Assistant yang didukung oleh Gemini. Ada yang bisa saya bantu hari ini?</p>
                        </div>
                    </div>
                </div>

                <!-- Input Area -->
                <div class="mt-4 border-t border-gray-700 pt-4">
                    <form id="chat-form" class="flex items-end space-x-3">
                        <div class="flex-1 relative">
                            <textarea
                                id="message-input"
                                rows="1"
                                placeholder="Ketik pesan Anda..."
                                class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 pr-12 text-white placeholder-gray-500 focus:outline-none focus:border-blue-500 resize-none"
                                style="max-height: 150px;"
                            ></textarea>
                        </div>
                        <button
                            type="submit"
                            id="send-btn"
                            class="bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white rounded-xl px-6 py-3 font-medium transition-all duration-200 flex items-center space-x-2 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <i class="fas fa-paper-plane"></i>
                            <span>Kirim</span>
                        </button>
                    </form>
                    <p class="text-xs text-gray-500 mt-2 text-center">
                        Tekan Enter untuk mengirim, Shift+Enter untuk baris baru
                    </p>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Chat history for context
        let chatHistory = [];

        // Elements
        const chatMessages = document.getElementById('chat-messages');
        const messageInput = document.getElementById('message-input');
        const chatForm = document.getElementById('chat-form');
        const sendBtn = document.getElementById('send-btn');

        // Configure marked for markdown parsing
        marked.setOptions({
            breaks: true,
            gfm: true,
        });

        // Auto-resize textarea
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 150) + 'px';
        });

        // Handle Enter key
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm.dispatchEvent(new Event('submit'));
            }
        });

        // Add user message to chat
        function addUserMessage(message) {
            const div = document.createElement('div');
            div.className = 'flex items-start space-x-3 justify-end';
            div.innerHTML = `
                <div class="bg-blue-600 rounded-2xl rounded-tr-none px-4 py-3 max-w-[80%]">
                    <p class="text-white whitespace-pre-wrap">${escapeHtml(message)}</p>
                </div>
                <div class="w-8 h-8 bg-gray-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-user text-white text-sm"></i>
                </div>
            `;
            chatMessages.appendChild(div);
            scrollToBottom();
        }

        // Add bot message to chat
        function addBotMessage(message) {
            const div = document.createElement('div');
            div.className = 'flex items-start space-x-3';
            div.innerHTML = `
                <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-robot text-white text-sm"></i>
                </div>
                <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3 max-w-[80%] message-content">
                    ${marked.parse(message)}
                </div>
            `;
            chatMessages.appendChild(div);
            scrollToBottom();
        }

        // Add typing indicator
        function addTypingIndicator() {
            const div = document.createElement('div');
            div.id = 'typing-indicator';
            div.className = 'flex items-start space-x-3';
            div.innerHTML = `
                <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-robot text-white text-sm"></i>
                </div>
                <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3">
                    <div class="typing-indicator flex space-x-1">
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                    </div>
                </div>
            `;
            chatMessages.appendChild(div);
            scrollToBottom();
        }

        // Remove typing indicator
        function removeTypingIndicator() {
            const indicator = document.getElementById('typing-indicator');
            if (indicator) {
                indicator.remove();
            }
        }

        // Scroll to bottom
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Clear chat
        function clearChat() {
            chatMessages.innerHTML = `
                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-robot text-white text-sm"></i>
                    </div>
                    <div class="bg-gray-800 rounded-2xl rounded-tl-none px-4 py-3 max-w-[80%]">
                        <p class="text-gray-200">Halo! 👋 Saya adalah AI Assistant yang didukung oleh Gemini. Ada yang bisa saya bantu hari ini?</p>
                    </div>
                </div>
            `;
            chatHistory = [];
        }

        // Handle form submit
        chatForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const message = messageInput.value.trim();
            if (!message) return;

            // Disable input
            messageInput.value = '';
            messageInput.style.height = 'auto';
            sendBtn.disabled = true;

            // Add user message
            addUserMessage(message);
            addTypingIndicator();

            try {
                const response = await fetch('/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        message: message,
                        history: chatHistory,
                    }),
                });

                const data = await response.json();
                removeTypingIndicator();

                if (data.success) {
                    addBotMessage(data.message);

                    // Update history
                    chatHistory.push({ role: 'user', message: message });
                    chatHistory.push({ role: 'model', message: data.message });

                    // Keep only last 10 exchanges for context
                    if (chatHistory.length > 20) {
                        chatHistory = chatHistory.slice(-20);
                    }
                } else {
                    addBotMessage('❌ ' + data.message);
                }
            } catch (error) {
                removeTypingIndicator();
                addBotMessage('❌ Terjadi kesalahan koneksi. Silakan coba lagi.');
                console.error('Error:', error);
            }

            sendBtn.disabled = false;
            messageInput.focus();
        });

        // Focus on input on load
        messageInput.focus();
    </script>
</body>
</html>
