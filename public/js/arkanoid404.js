const canvas = document.getElementById('arkanoid-canvas');
const context = canvas?.getContext('2d');
const scoreBox = document.getElementById('arkanoid-score');
const statusBox = document.getElementById('arkanoid-status');
const startButton = document.getElementById('arkanoid-start');
const resetButton = document.getElementById('arkanoid-reset');

if (canvas && context) {
    const state = {
        running: false,
        finished: false,
        score: 0,
        lives: 3,
        keys: new Set(),
        paddle: { x: 280, y: 390, width: 160, height: 15, speed: 8 },
        ball: { x: 360, y: 330, radius: 9, dx: 4, dy: -5 },
        bricks: []
    };
    const rows = 5;
    const cols = 9;
    const brick = { width: 62, height: 20, gap: 10, top: 74, left: 42 };

    function setStatus(text) {
        if (statusBox) statusBox.textContent = text;
    }

    function updateScore() {
        if (scoreBox) scoreBox.textContent = String(state.score);
    }

    function buildBricks() {
        state.bricks = [];
        for (let row = 0; row < rows; row += 1) {
            for (let col = 0; col < cols; col += 1) {
                state.bricks.push({
                    x: brick.left + col * (brick.width + brick.gap),
                    y: brick.top + row * (brick.height + brick.gap),
                    width: brick.width,
                    height: brick.height,
                    active: true,
                    tone: row
                });
            }
        }
    }

    function resetGame() {
        state.running = false;
        state.finished = false;
        state.score = 0;
        state.lives = 3;
        state.paddle.x = (canvas.width - state.paddle.width) / 2;
        state.ball.x = canvas.width / 2;
        state.ball.y = 330;
        state.ball.dx = 4;
        state.ball.dy = -5;
        buildBricks();
        updateScore();
        setStatus('Pulsa jugar. Usa las flechas, A/D, el ratón o desliza en móvil.');
        draw();
    }

    function drawBackground() {
        const gradient = context.createLinearGradient(0, 0, canvas.width, canvas.height);
        gradient.addColorStop(0, '#15151a');
        gradient.addColorStop(0.55, '#08080a');
        gradient.addColorStop(1, '#23090b');
        context.fillStyle = gradient;
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.strokeStyle = 'rgba(255,255,255,.08)';
        context.lineWidth = 1;
        for (let x = 0; x < canvas.width; x += 48) {
            context.beginPath();
            context.moveTo(x, 0);
            context.lineTo(x + 90, canvas.height);
            context.stroke();
        }
    }

    function drawBricks() {
        state.bricks.forEach(item => {
            if (!item.active) return;
            const intensity = 44 + item.tone * 26;
            context.fillStyle = `rgb(255, ${intensity}, ${intensity})`;
            context.shadowColor = 'rgba(255,42,42,.35)';
            context.shadowBlur = 12;
            context.fillRect(item.x, item.y, item.width, item.height);
            context.shadowBlur = 0;
            context.fillStyle = 'rgba(255,255,255,.22)';
            context.fillRect(item.x, item.y, item.width, 3);
        });
    }

    function drawPaddle() {
        context.fillStyle = '#f5f5f7';
        context.fillRect(state.paddle.x, state.paddle.y, state.paddle.width, state.paddle.height);
        context.fillStyle = '#ff2a2a';
        context.fillRect(state.paddle.x + state.paddle.width * 0.36, state.paddle.y, state.paddle.width * 0.28, state.paddle.height);
    }

    function drawBall() {
        context.beginPath();
        context.arc(state.ball.x, state.ball.y, state.ball.radius, 0, Math.PI * 2);
        context.fillStyle = '#ffffff';
        context.shadowColor = '#ff2a2a';
        context.shadowBlur = 18;
        context.fill();
        context.shadowBlur = 0;
    }

    function drawHud() {
        context.fillStyle = 'rgba(255,255,255,.78)';
        context.font = '700 16px Inter, system-ui, sans-serif';
        context.fillText(`VIDAS ${state.lives}`, 24, 34);
        context.fillText('404', canvas.width - 62, 34);
        if (!state.running) {
            context.fillStyle = 'rgba(0,0,0,.56)';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.fillStyle = '#ffffff';
            context.font = '900 34px Inter, system-ui, sans-serif';
            context.textAlign = 'center';
            context.fillText(state.finished ? 'FIN DE PARTIDA' : 'PULSA JUGAR', canvas.width / 2, canvas.height / 2 - 8);
            context.font = '600 15px Inter, system-ui, sans-serif';
            context.fillStyle = 'rgba(255,255,255,.74)';
            context.fillText(state.finished ? 'Reinicia para intentarlo otra vez' : 'Rompe todos los bloques para volver a pista', canvas.width / 2, canvas.height / 2 + 24);
            context.textAlign = 'left';
        }
    }

    function draw() {
        drawBackground();
        drawBricks();
        drawPaddle();
        drawBall();
        drawHud();
    }

    function movePaddle() {
        if (state.keys.has('ArrowLeft') || state.keys.has('a')) state.paddle.x -= state.paddle.speed;
        if (state.keys.has('ArrowRight') || state.keys.has('d')) state.paddle.x += state.paddle.speed;
        state.paddle.x = Math.max(0, Math.min(canvas.width - state.paddle.width, state.paddle.x));
    }

    function collideBricks() {
        state.bricks.forEach(item => {
            if (!item.active) return;
            const insideX = state.ball.x > item.x && state.ball.x < item.x + item.width;
            const insideY = state.ball.y - state.ball.radius < item.y + item.height && state.ball.y + state.ball.radius > item.y;
            if (!insideX || !insideY) return;
            item.active = false;
            state.ball.dy *= -1;
            state.score += 10;
            updateScore();
        });
        if (state.bricks.every(item => !item.active)) {
            state.running = false;
            state.finished = true;
            setStatus('Has despejado la ruta. Ya puedes volver al inicio del taller.');
        }
    }

    function moveBall() {
        state.ball.x += state.ball.dx;
        state.ball.y += state.ball.dy;
        if (state.ball.x + state.ball.radius > canvas.width || state.ball.x - state.ball.radius < 0) state.ball.dx *= -1;
        if (state.ball.y - state.ball.radius < 0) state.ball.dy *= -1;
        const touchesPaddle = state.ball.y + state.ball.radius >= state.paddle.y
            && state.ball.y - state.ball.radius <= state.paddle.y + state.paddle.height
            && state.ball.x >= state.paddle.x
            && state.ball.x <= state.paddle.x + state.paddle.width;
        if (touchesPaddle) {
            const hit = (state.ball.x - (state.paddle.x + state.paddle.width / 2)) / (state.paddle.width / 2);
            state.ball.dx = hit * 6;
            state.ball.dy = -Math.abs(state.ball.dy);
        }
        if (state.ball.y - state.ball.radius > canvas.height) {
            state.lives -= 1;
            if (state.lives <= 0) {
                state.running = false;
                state.finished = true;
                setStatus('Se acabaron las vidas. Reinicia y vuelve a darle gas.');
                return;
            }
            state.ball.x = canvas.width / 2;
            state.ball.y = 330;
            state.ball.dx = state.ball.dx < 0 ? -4 : 4;
            state.ball.dy = -5;
            state.running = false;
            setStatus(`Te quedan ${state.lives} vidas. Pulsa jugar para continuar.`);
        }
    }

    function tick() {
        if (state.running) {
            movePaddle();
            moveBall();
            collideBricks();
        }
        draw();
        requestAnimationFrame(tick);
    }

    function setPaddleFromClientX(clientX) {
        const rect = canvas.getBoundingClientRect();
        const ratio = canvas.width / rect.width;
        state.paddle.x = (clientX - rect.left) * ratio - state.paddle.width / 2;
        state.paddle.x = Math.max(0, Math.min(canvas.width - state.paddle.width, state.paddle.x));
    }

    window.addEventListener('keydown', event => {
        if (['ArrowLeft', 'ArrowRight', 'a', 'd'].includes(event.key)) {
            state.keys.add(event.key);
            event.preventDefault();
        }
        if (event.key === ' ' && !state.running) {
            state.running = true;
            setStatus('Juego en marcha.');
            event.preventDefault();
        }
    });
    window.addEventListener('keyup', event => state.keys.delete(event.key));
    canvas.addEventListener('mousemove', event => setPaddleFromClientX(event.clientX));
    canvas.addEventListener('touchmove', event => {
        setPaddleFromClientX(event.touches[0].clientX);
        event.preventDefault();
    }, { passive: false });
    startButton?.addEventListener('click', () => {
        if (state.finished) resetGame();
        state.running = true;
        setStatus('Juego en marcha.');
    });
    resetButton?.addEventListener('click', resetGame);

    resetGame();
    requestAnimationFrame(tick);
}
