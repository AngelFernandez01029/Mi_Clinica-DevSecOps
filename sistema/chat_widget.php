<!-- Componente de Chat Flotante para la Clínica -->
<div id="chat-widget-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999; font-family: Arial, sans-serif;">
    <!-- Botón flotante para abrir/cerrar -->
    <button id="chat-toggle-btn" style="background-color: #007bff; color: white; border: none; border-radius: 50px; width: 60px; height: 60px; font-size: 24px; cursor: pointer; box-shadow: 0px 4px 10px rgba(0,0,0,0.3);">💬</button>

    <!-- Ventana del chat (oculta por defecto) -->
    <div id="chat-window" style="display: none; width: 320px; height: 450px; background: white; border-radius: 10px; box-shadow: 0px 5px 20px rgba(0,0,0,0.3); flex-direction: column; overflow: hidden; position: absolute; bottom: 70px; right: 0;">
        <div style="background: #007bff; color: white; padding: 12px; font-weight: bold; display: flex; justify-content: space-between;">
            <span>Asistente Médico IA</span>
            <button id="chat-close-btn" style="background: none; border: none; color: white; font-size: 16px; cursor: pointer;">✕</button>
        </div>
        <div id="chat-messages" style="flex: 1; padding: 10px; overflow-y: auto; font-size: 14px; background: #f8f9fa;">
            <div style="margin-bottom: 10px; background: #e9ecef; padding: 8px; border-radius: 5px; width: fit-content; max-width: 80%;">¡Hola! Soy tu asistente virtual de la clínica. ¿En qué puedo ayudarte hoy con tus citas u horarios?</div>
        </div>
        <div style="padding: 10px; border-top: 1px solid #ddd; display: flex; background: white;">
            <input type="text" id="chat-input" placeholder="Escribe tu consulta..." style="flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px; outline: none;">
            <button id="chat-send-btn" style="background: #007bff; color: white; border: none; padding: 8px 12px; margin-left: 5px; border-radius: 4px; cursor: pointer;">Enviar</button>
        </div>
    </div>
</div>

<script>
document.getElementById('chat-toggle-btn').onclick = function() {
    var win = document.getElementById('chat-window');
    win.style.display = win.style.display === 'none' ? 'flex' : 'none';
};
document.getElementById('chat-close-btn').onclick = function() {
    document.getElementById('chat-window').style.display = 'none';
};

document.getElementById('chat-send-btn').onclick = enviarMensaje;
document.getElementById('chat-input').onkeypress = function(e) {
    if (e.key === 'Enter') enviarMensaje();
};

function enviarMensaje() {
    var input = document.getElementById('chat-input');
    var mensaje = input.value.trim();
    if (!mensaje) return;

    var container = document.getElementById('chat-messages');
    container.innerHTML += '<div style="margin-bottom: 10px; background: #007bff; color: white; padding: 8px; border-radius: 5px; margin-left: auto; width: fit-content; max-width: 80%;">'+ mensaje +'</div>';
    input.value = '';
    container.scrollTop = container.scrollHeight;

    // Petición POST al controlador que acabamos de crear
    fetch('controls/AgentController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mensaje: mensaje })
    })
    .then(res => res.json())
    .then(data => {
        container.innerHTML += '<div style="margin-bottom: 10px; background: #e9ecef; padding: 8px; border-radius: 5px; width: fit-content; max-width: 80%;">'+ (data.reply || 'Sin respuesta') +'</div>';
        container.scrollTop = container.scrollHeight;
    })
    .catch(err => {
        container.innerHTML += '<div style="margin-bottom: 10px; background: #f8d7da; color: #721c24; padding: 8px; border-radius: 5px; width: fit-content; max-width: 80%;">Error de conexión con el agente.</div>';
    });
}
</script>