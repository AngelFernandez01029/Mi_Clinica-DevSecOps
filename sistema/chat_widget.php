<!-- Componente de Chat Flotante para la Clínica -->
<div id="chat-widget-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999; font-family: Arial, sans-serif;">
    <!-- Botón flotante para abrir/cerrar -->
    <button id="chat-toggle-btn" title="Abrir asistente virtual" style="background-color: #007bff; color: white; border: none; border-radius: 50px; width: 60px; height: 60px; font-size: 24px; cursor: pointer; box-shadow: 0px 4px 10px rgba(0,0,0,0.3);">💬</button>

    <!-- Ventana del chat (oculta por defecto) -->
    <div id="chat-window" style="display: none; width: 340px; height: 460px; background: white; border-radius: 10px; box-shadow: 0px 5px 20px rgba(0,0,0,0.3); flex-direction: column; overflow: hidden; position: absolute; bottom: 70px; right: 0;">
        <div style="background: #007bff; color: white; padding: 12px; font-weight: bold; display: flex; justify-content: space-between; align-items: center;">
            <span>Asistente Médico IA</span>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button id="chat-reset-btn" title="Reiniciar conversación" style="background: rgba(255,255,255,0.18); border: none; color: white; font-size: 12px; padding: 4px 8px; border-radius: 4px; cursor: pointer;">Nueva</button>
                <button id="chat-close-btn" title="Cerrar" style="background: none; border: none; color: white; font-size: 16px; cursor: pointer;">✕</button>
            </div>
        </div>
        <div id="chat-messages" style="flex: 1; padding: 10px; overflow-y: auto; font-size: 14px; background: #f8f9fa; display: flex; flex-direction: column;">
            <div style="margin-bottom: 10px; background: #e9ecef; padding: 8px 10px; border-radius: 8px; width: fit-content; max-width: 85%; white-space: pre-wrap;">¡Hola! Soy tu asistente virtual de Mi Clínica. ¿En qué puedo ayudarte hoy con especialidades, horarios médicos o el estado de tus citas?</div>
        </div>
        <div style="padding: 10px; border-top: 1px solid #ddd; display: flex; background: white;">
            <input type="text" id="chat-input" maxlength="1000" placeholder="Escribe tu consulta..." style="flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px; outline: none;">
            <button id="chat-send-btn" style="background: #007bff; color: white; border: none; padding: 8px 12px; margin-left: 5px; border-radius: 4px; cursor: pointer;">Enviar</button>
        </div>
    </div>
</div>

<script>
(function() {
    var INITIAL_GREETING = '¡Hola! Soy tu asistente virtual de Mi Clínica. ¿En qué puedo ayudarte hoy con especialidades, horarios médicos o el estado de tus citas?';
    var chatHistory = [];
    var isSending = false;

    var toggleBtn = document.getElementById('chat-toggle-btn');
    var closeBtn = document.getElementById('chat-close-btn');
    var resetBtn = document.getElementById('chat-reset-btn');
    var sendBtn = document.getElementById('chat-send-btn');
    var input = document.getElementById('chat-input');
    var container = document.getElementById('chat-messages');

    toggleBtn.onclick = function() {
        var win = document.getElementById('chat-window');
        win.style.display = win.style.display === 'none' ? 'flex' : 'none';
        if (win.style.display === 'flex') {
            input.focus();
        }
    };

    closeBtn.onclick = function() {
        document.getElementById('chat-window').style.display = 'none';
    };

    resetBtn.onclick = function() {
        if (isSending) return;
        chatHistory = [];
        container.textContent = '';
        agregarBurbuja(INITIAL_GREETING, 'bot');
        input.focus();
    };

    sendBtn.onclick = enviarMensaje;
    input.onkeydown = function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            enviarMensaje();
        }
    };

    function agregarBurbuja(texto, tipo) {
        var bubble = document.createElement('div');
        bubble.style.marginBottom = '10px';
        bubble.style.padding = '8px 10px';
        bubble.style.borderRadius = '8px';
        bubble.style.width = 'fit-content';
        bubble.style.maxWidth = '85%';
        bubble.style.whiteSpace = 'pre-wrap';
        bubble.style.wordBreak = 'break-word';

        if (tipo === 'user') {
            bubble.style.background = '#007bff';
            bubble.style.color = 'white';
            bubble.style.marginLeft = 'auto';
        } else if (tipo === 'error') {
            bubble.style.background = '#f8d7da';
            bubble.style.color = '#721c24';
        } else {
            bubble.style.background = '#e9ecef';
            bubble.style.color = '#212529';
        }

        bubble.textContent = texto;
        container.appendChild(bubble);
        container.scrollTop = container.scrollHeight;
        return bubble;
    }

    function enviarMensaje() {
        if (isSending) return;
        var mensaje = input.value.trim();
        if (!mensaje) return;

        isSending = true;
        sendBtn.disabled = true;
        input.value = '';

        agregarBurbuja(mensaje, 'user');
        var loadingBubble = agregarBurbuja('Escribiendo...', 'bot');
        var historialEnviar = chatHistory.slice(-8);

        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var timeoutId = controller ? setTimeout(function() { controller.abort(); }, 50000) : null;

        fetch('controls/AgentController.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            signal: controller ? controller.signal : undefined,
            body: JSON.stringify({
                mensaje: mensaje,
                historial: historialEnviar
            })
        })
        .then(function(res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function(data) {
            var reply = (data && data.reply) ? data.reply : 'Sin respuesta.';
            loadingBubble.textContent = reply;
            chatHistory.push({ role: 'user', content: mensaje });
            chatHistory.push({ role: 'assistant', content: reply });
            if (chatHistory.length > 16) {
                chatHistory = chatHistory.slice(-16);
            }
            container.scrollTop = container.scrollHeight;
        })
        .catch(function(err) {
            loadingBubble.style.background = '#f8d7da';
            loadingBubble.style.color = '#721c24';
            if (err && err.name === 'AbortError') {
                loadingBubble.textContent = 'Tiempo de espera agotado al contactar al agente. Intenta de nuevo.';
            } else {
                loadingBubble.textContent = 'Error de conexión con el agente.';
            }
        })
        .finally(function() {
            if (timeoutId) clearTimeout(timeoutId);
            isSending = false;
            sendBtn.disabled = false;
            input.focus();
        });
    }
})();
</script>
