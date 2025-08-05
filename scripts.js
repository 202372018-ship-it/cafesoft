// Funciones para manejar eventos del dashboard
function initHomeEvents() {
    document.getElementById("btn-add-product")?.addEventListener("click", () => {
        renderAddProduct();
    });
    
    document.getElementById("btn-go-ventas")?.addEventListener("click", () => {
        setActiveNav('nav-ventas');
        renderVentas();
    });
    
    document.getElementById("btn-go-reportes")?.addEventListener("click", () => {
        setActiveNav('nav-reportes');
        renderReportes();
    });
}

// Funciones para el chat
function initChatEvents() {
    const chatToggle = document.getElementById("chat-toggle");
    const closeChat = document.getElementById("close-chat");
    const sendMessageBtn = document.getElementById("send-message");
    const chatInput = document.getElementById("chat-input");
    const chatMessages = document.getElementById("chat-messages");
    const unreadCount = document.getElementById("unread-count");
    
    // Alternar visibilidad del chat
    chatToggle.addEventListener("click", () => {
        const chatModal = document.getElementById("chat-modal");
        chatModal.classList.toggle('active');
        
        if (chatModal.classList.contains('active')) {
            loadChatMessages(currentRoom);
            unreadCount.classList.add('hidden');
            unreadMessages = 0;
        }
    });
    
    closeChat.addEventListener("click", () => {
        document.getElementById("chat-modal").classList.remove('active');
    });
    
    // Enviar mensaje
    sendMessageBtn.addEventListener("click", sendChatMessage);
    
    chatInput.addEventListener("keypress", (e) => {
        if (e.key === 'Enter') {
            sendChatMessage();
        }
    });
    
    // Cambiar sala de chat
    document.querySelectorAll('.chat-room').forEach(room => {
        room.addEventListener('click', () => {
            document.querySelectorAll('.chat-room').forEach(r => r.classList.remove('active'));
            room.classList.add('active');
            currentRoom = room.getAttribute('data-room');
            loadChatMessages(currentRoom);
        });
    });
    
    // Comprobar nuevos mensajes periódicamente
    setInterval(checkNewMessages, 5000);
}

// Cargar mensajes del chat
function loadChatMessages(salaId) {
    fetch(`ajax/chat_get.php?sala_id=${salaId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const chatMessages = document.getElementById('chat-messages');
                chatMessages.innerHTML = '';
                
                data.mensajes.forEach(msg => {
                    const isOwnMessage = msg.usuario_id == currentUserId;
                    renderChatMessage(msg.nombre_completo, msg.mensaje, isOwnMessage);
                });
            }
        });
}

// Enviar mensaje de chat
function sendChatMessage() {
    const input = document.getElementById("chat-input");
    const message = input.value.trim();
    
    if (message) {
        const formData = new FormData();
        formData.append('sala_id', currentRoom);
        formData.append('mensaje', message);
        
        fetch('ajax/chat_send.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderChatMessage('Tú', message, true);
                input.value = '';
            }
        });
    }
}

// Renderizar mensaje en el chat
function renderChatMessage(user, message, isOwnMessage = false) {
    const chatMessages = document.getElementById('chat-messages');
    const messageElement = document.createElement('div');
    messageElement.className = `message ${isOwnMessage ? 'right' : 'left'}`;
    
    const now = new Date();
    const timeString = `${now.getHours()}:${now.getMinutes().toString().padStart(2, '0')}`;
    
    messageElement.innerHTML = `
        <div class="font-medium">${isOwnMessage ? 'Tú' : user}</div>
        <div>${message}</div>
        <div class="message-time">${timeString}</div>
    `;
    
    chatMessages.appendChild(messageElement);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Comprobar si hay nuevos mensajes
function checkNewMessages() {
    const chatModal = document.getElementById('chat-modal');
    if (chatModal.classList.contains('active')) return;
    
    fetch(`ajax/chat_unread.php?last_check=${lastMessageCheck}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.count > 0) {
                unreadMessages += data.count;
                document.getElementById('unread-count').textContent = unreadMessages;
                document.getElementById('unread-count').classList.remove('hidden');
                
                // Sonido de notificación
                const notificationSound = new Audio('notification.mp3');
                notificationSound.play().catch(e => console.log("Error de audio:", e));
            }
            lastMessageCheck = new Date().toISOString();
        });
}