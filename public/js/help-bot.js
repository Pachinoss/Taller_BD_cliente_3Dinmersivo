if (typeof document !== 'undefined') {
    const history = [];
    let busy = false;
    const panel = document.getElementById('help-bot');
    const toggle = document.getElementById('help-bot-toggle');
    const input = document.getElementById('help-bot-input');
    const log = document.getElementById('help-bot-messages');
    const append = (text, user = false, link = null) => {
        const bubble = document.createElement('div');
        bubble.className = 'help-bot-message' + (user ? ' is-user' : '');
        const label = document.createElement('strong');
        label.textContent = user ? 'Tú' : 'Asistente';
        const content = document.createElement('p');
        content.textContent = text;
        bubble.append(label, content);
        if (link) {
            const anchor = document.createElement('a');
            anchor.textContent = link[0]; anchor.href = link[1];
            bubble.append(anchor);
        }
        log.append(bubble);
        while (log.children.length > 40) log.firstElementChild.remove();
        log.scrollTop = log.scrollHeight;
    };
    const setOpen = open => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar asistente del taller' : 'Abrir asistente del taller');
        (open ? input : toggle).focus();
    };
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    document.getElementById('help-bot-close').addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.stopPropagation(); setOpen(false); }
    });
    const ask = async message => {
        if (busy) return;
        message = message.trim().slice(0, 800);
        if (!message) return;
        append(message, true);
        input.value = '';
        busy = true;
        const send = document.querySelector('#help-bot-form [type="submit"]');
        send.disabled = true;
        const status = document.getElementById('help-assistant-status');
        status.textContent = 'Preparando tu respuesta…';
        try {
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 95000);
            let response;
            try {
                response = await fetch((window.APP_BASE_PATH || '/') + 'api/assistant', {
                    method: 'POST', signal: controller.signal,
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ message, history: history.slice(-6) })
                });
            } finally { clearTimeout(timeout); }
            const answer = await response.json();
            if (!response.ok || typeof answer.text !== 'string') throw new Error('unavailable');
            history.push({ role: 'user', content: message }, { role: 'assistant', content: answer.text });
            if (history.length > 6) history.splice(0, history.length - 6);
            append(answer.text, false, answer.link);
        } catch {
            append('Ahora mismo no puedo responder a tu consulta. Puedes intentarlo de nuevo o hablar con el equipo del taller en el 919 515 580.', false, ['Llamar al taller', 'tel:+34919515580']);
        } finally {
            status.textContent = '';
            send.disabled = false;
            busy = false;
            if (!panel.hidden) input.focus();
        }
    };
    document.getElementById('help-bot-form').addEventListener('submit', event => { event.preventDefault(); ask(input.value); });
    panel.querySelectorAll('.help-bot-options button').forEach(button => button.addEventListener('click', () => ask(button.textContent)));
    append('¡Hola! Soy tu asistente virtual de Motor Performance. Cuéntame qué necesitas: puedo acompañarte para pedir una cita, gestionar tu coche o encontrar ayuda con un código DTC. ¿Por dónde empezamos?');
}
