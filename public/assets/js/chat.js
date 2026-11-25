document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('chat-button');
  const box = document.getElementById('chat-box');
  const close = document.getElementById('chat-close');
  const sendBtn = document.getElementById('chat-send');
  const input = document.getElementById('chat-input-field');
  const messagesDiv = document.getElementById('chat-messages');

  if (!btn || !box || !close || !sendBtn || !input || !messagesDiv) {
    console.error('Chat: Không tìm thấy đủ phần tử HTML cần thiết.');
    return;
  }

  const chatEndpoint = (window.APP_BASE_URL || '') + '/api/chat';

  let greeted = false;
  let sending = false;

  function addMessage(text, type) {
    const msg = document.createElement('div');
    msg.className = 'chat-message ' + type;
    msg.textContent = text;
    messagesDiv.appendChild(msg);
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
    return msg;
  }

  function toggleBox() {
    box.classList.toggle('hidden');

    if (!box.classList.contains('hidden')) {
      input.focus();

      if (!greeted) {
        addMessage('Xin chào! Tôi có thể giúp gì cho bạn?', 'bot');
        greeted = true;
      }
    }
  }

  btn.addEventListener('click', toggleBox);
  close.addEventListener('click', toggleBox);

  async function sendMessage() {
    const text = input.value.trim();

    if (!text || sending) return;

    addMessage(text, 'user');
    input.value = '';
    sending = true;
    sendBtn.disabled = true;

    const loading = addMessage('Đang trả lời...', 'bot');

    try {
      const response = await fetch(chatEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ message: text })
      });

      const raw = await response.text();
      let data;

      try {
        data = JSON.parse(raw);
      } catch {
        throw new Error(
          'Máy chủ không trả về JSON hợp lệ. Kiểm tra PHP và cấu hình ứng dụng.'
        );
      }

      if (!response.ok) {
        throw new Error(
          data.error || `Yêu cầu thất bại (HTTP ${response.status}).`
        );
      }

      if (typeof data.reply !== 'string' || !data.reply.trim()) {
        throw new Error(data.error || 'Chatbot chưa trả về câu trả lời.');
      }

      loading.textContent = data.reply;
    } catch (error) {
      console.error('Chat error:', error);
      loading.textContent = 'Không thể trả lời: ' + error.message;
    } finally {
      sending = false;
      sendBtn.disabled = false;
      input.focus();
    }
  }

  sendBtn.addEventListener('click', sendMessage);

  input.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && !event.isComposing) {
      event.preventDefault();
      sendMessage();
    }
  });
});
