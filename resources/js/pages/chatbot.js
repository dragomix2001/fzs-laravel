const chatForm = document.getElementById('chatForm');
if (chatForm) {
    const messageInput = document.getElementById('messageInput');
    const chatMessages = document.getElementById('chatMessages');
    const clearHistoryButton = document.getElementById('clearHistory');
    const quickQuestionButtons = document.querySelectorAll('.quick-question');

    const scrollToBottom = () => {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    const addMessage = (content, isUser = false) => {
        const message = document.createElement('div');
        message.className = `message ${isUser ? 'user-message' : 'bot-message'} mb-3`;

        const row = document.createElement('div');
        row.className = 'flex';
        const avatar = document.createElement('div');
        avatar.className = `avatar ${isUser ? 'bg-secondary' : 'bg-primary'} text-white rounded-full flex items-center justify-center mr-2 shrink-0`;
        avatar.style.cssText = 'width: 40px; height: 40px;';
        const icon = document.createElement('i');
        icon.className = `fas ${isUser ? 'fa-user' : 'fa-robot'}`;
        avatar.append(icon);

        const contentContainer = document.createElement('div');
        contentContainer.className = `message-content ${isUser ? 'bg-primary text-white' : 'bg-white'} p-3 rounded-lg shadow-sm`;
        contentContainer.style.maxWidth = '80%';
        const paragraph = document.createElement('p');
        paragraph.className = 'mb-0 text-sm';
        paragraph.textContent = content;
        contentContainer.append(paragraph);
        row.append(avatar, contentContainer);
        message.append(row);
        chatMessages.append(message);
        scrollToBottom();
    };

    const showTypingIndicator = () => {
        const message = document.createElement('div');
        message.id = 'typingIndicator';
        message.className = 'message bot-message mb-3';
        const row = document.createElement('div');
        row.className = 'flex';
        const avatar = document.createElement('div');
        avatar.className = 'avatar bg-primary text-white rounded-full flex items-center justify-center mr-2 shrink-0';
        avatar.style.cssText = 'width: 40px; height: 40px;';
        const icon = document.createElement('i');
        icon.className = 'fas fa-robot';
        avatar.append(icon);
        const content = document.createElement('div');
        content.className = 'message-content bg-white p-3 rounded-lg shadow-sm';
        const indicator = document.createElement('div');
        indicator.className = 'typing-indicator';
        indicator.innerHTML = '<span></span><span></span><span></span>';
        content.append(indicator);
        row.append(avatar, content);
        message.append(row);
        chatMessages.append(message);
        scrollToBottom();
    };

    const removeTypingIndicator = () => {
        document.getElementById('typingIndicator')?.remove();
    };

    const sendMessage = async (message) => {
        if (!message.trim()) return;
        addMessage(message, true);
        messageInput.value = '';
        showTypingIndicator();

        try {
            const response = await fetch(chatForm.dataset.chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ message }),
            });
            if (!response.ok) throw new Error(`Request failed with status ${response.status}`);
            const data = await response.json();
            removeTypingIndicator();
            if (data.success) addMessage(data.message);
            else addMessage('Извините, дошло је до грешке. Молимо покушајте поново.');
        } catch (error) {
            console.error('Error:', error);
            removeTypingIndicator();
            addMessage('Извините, дошло је до грешке. Молимо покушајте поново.');
        }
    };

    chatForm.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(messageInput.value.trim());
    });

    messageInput.addEventListener('keypress', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            sendMessage(messageInput.value.trim());
        }
    });

    quickQuestionButtons.forEach((button) => {
        button.addEventListener('click', () => sendMessage(button.dataset.question));
    });

    clearHistoryButton?.addEventListener('click', async () => {
        if (!window.confirm('Да ли сте сигурни да желите да обришете историју разговора?')) return;
        try {
            const response = await fetch(chatForm.dataset.clearUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            });
            if (!response.ok) throw new Error(`Request failed with status ${response.status}`);
            const data = await response.json();
            if (data.success) {
                chatMessages.replaceChildren();
                addMessage('Историја разговора је обрисана. Како могу да вам помогнем?');
            }
        } catch (error) {
            console.error('Error:', error);
        }
    });

    scrollToBottom();
}
