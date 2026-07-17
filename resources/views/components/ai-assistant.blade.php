<div id="rs8-ai-button" title="Open RS8 AI Assistant">
    <i class="fas fa-robot"></i>
</div>

<div id="rs8-ai-box">
    <div class="rs8-ai-header">
        <div>
            <strong>RS8 AI Assistant</strong>
            <small>Conversational database copilot</small>
        </div>
        <div class="rs8-ai-header-actions">
            <button type="button" id="rs8-ai-reset" title="New conversation">
                <i class="fas fa-rotate-right"></i>
            </button>
            <button type="button" id="rs8-ai-close" title="Close">&times;</button>
        </div>
    </div>

    <div id="rs8-ai-messages">
        <div class="ai-msg bot">
            Hi! Ako ang RS8 AI Assistant. Pwede tayong mag-usap nang tuloy-tuloy tungkol sa assets, employees, branches, assignments, warranty, at system processes.
        </div>
    </div>

    <div class="rs8-ai-input-area">
        <input type="text" id="rs8-ai-input" placeholder="Type your question..." autocomplete="off">
        <button type="button" id="rs8-ai-send" title="Send">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
</div>

<style>
    #rs8-ai-button {
        position: fixed; right: 25px; bottom: 25px; width: 58px; height: 58px;
        background: #ed1c24; color: #fff; border-radius: 50%; display: flex;
        align-items: center; justify-content: center; box-shadow: 0 8px 22px rgba(0,0,0,.25);
        cursor: pointer; z-index: 9999; font-size: 24px;
    }
    #rs8-ai-box {
        position: fixed; right: 25px; bottom: 95px; width: 380px; height: 500px;
        background: #fff; border-radius: 16px; box-shadow: 0 12px 35px rgba(0,0,0,.25);
        overflow: hidden; display: none; flex-direction: column; z-index: 9999; border: 1px solid #eee;
    }
    .rs8-ai-header {
        background: #111; color: #fff; padding: 12px 14px; display: flex;
        justify-content: space-between; align-items: center;
    }
    .rs8-ai-header strong, .rs8-ai-header small { display: block; }
    .rs8-ai-header small { color: #bbb; font-size: 11px; margin-top: 2px; }
    .rs8-ai-header-actions { display: flex; align-items: center; gap: 5px; }
    #rs8-ai-reset, #rs8-ai-close {
        background: none; border: none; color: #fff; width: 32px; height: 32px;
        display: inline-flex; align-items: center; justify-content: center; border-radius: 7px;
    }
    #rs8-ai-reset:hover, #rs8-ai-close:hover { background: rgba(255,255,255,.12); }
    #rs8-ai-close { font-size: 24px; line-height: 1; }
    #rs8-ai-messages { flex: 1; padding: 15px; overflow-y: auto; background: #f4f6f9; }
    .ai-msg {
        padding: 10px 12px; border-radius: 12px; margin-bottom: 10px; font-size: 14px;
        max-width: 88%; white-space: pre-line; overflow-wrap: anywhere;
    }
    .ai-msg.bot { background: #fff; color: #111; border: 1px solid #e9ecef; }
    .ai-msg.user { background: #ed1c24; color: #fff; margin-left: auto; }
    .ai-msg.typing { color: #777; font-style: italic; }
    .rs8-ai-input-area { display: flex; border-top: 1px solid #eee; padding: 10px; background: #fff; }
    #rs8-ai-input { flex: 1; border: 1px solid #ddd; border-radius: 10px; padding: 10px; outline: none; }
    #rs8-ai-input:focus { border-color: #ed1c24; }
    #rs8-ai-send { margin-left: 8px; background: #ed1c24; color: #fff; border: none; border-radius: 10px; width: 45px; }
    #rs8-ai-send:disabled, #rs8-ai-input:disabled { opacity: .65; cursor: not-allowed; }
    @media (max-width: 480px) {
        #rs8-ai-box { right: 10px; left: 10px; bottom: 85px; width: auto; height: 70vh; }
        #rs8-ai-button { right: 18px; bottom: 18px; }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const aiButton = document.getElementById('rs8-ai-button');
        const aiBox = document.getElementById('rs8-ai-box');
        const aiClose = document.getElementById('rs8-ai-close');
        const aiReset = document.getElementById('rs8-ai-reset');
        const aiSend = document.getElementById('rs8-ai-send');
        const aiInput = document.getElementById('rs8-ai-input');
        const aiMessages = document.getElementById('rs8-ai-messages');
        let sending = false;

        aiButton.addEventListener('click', function () {
            aiBox.style.display = 'flex';
            aiInput.focus();
        });
        aiClose.addEventListener('click', () => aiBox.style.display = 'none');
        aiSend.addEventListener('click', sendMessage);
        aiInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                sendMessage();
            }
        });
        aiReset.addEventListener('click', resetConversation);

        function addMessage(text, sender, extraClass = '') {
            const div = document.createElement('div');
            div.className = 'ai-msg ' + sender + (extraClass ? ' ' + extraClass : '');
            div.textContent = text;
            aiMessages.appendChild(div);
            aiMessages.scrollTop = aiMessages.scrollHeight;
            return div;
        }

        function setSending(state) {
            sending = state;
            aiSend.disabled = state;
            aiInput.disabled = state;
        }

        async function sendMessage() {
            const message = aiInput.value.trim();
            if (!message || sending) return;

            addMessage(message, 'user');
            aiInput.value = '';
            const typing = addMessage('Typing...', 'bot', 'typing');
            setSending(true);

            try {
                const response = await fetch("{{ route('ai.chat') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ message })
                });
                const data = await response.json();
                typing.classList.remove('typing');
                typing.textContent = data.reply || 'Hindi ko nasagot ang tanong.';
            } catch (error) {
                typing.classList.remove('typing');
                typing.textContent = 'May error sa AI Assistant. Pakisubukan muli.';
            } finally {
                setSending(false);
                aiInput.focus();
                aiMessages.scrollTop = aiMessages.scrollHeight;
            }
        }

        async function resetConversation() {
            if (sending) return;

            try {
                const response = await fetch("{{ route('ai.reset') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await response.json();
                aiMessages.innerHTML = '';
                addMessage(data.message || 'Nagsimula na tayo ng bagong usapan.', 'bot');
                aiInput.focus();
            } catch (error) {
                addMessage('Hindi ma-reset ang conversation sa ngayon.', 'bot');
            }
        }
    });
</script>
