document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('chat-button');
  const box = document.getElementById('chat-box');
  const close = document.getElementById('chat-close');
  const clearBtn = document.getElementById('chat-clear');
  const sendBtn = document.getElementById('chat-send');
  const input = document.getElementById('chat-input-field');
  const messagesDiv = document.getElementById('chat-messages');
  const quickReplies = document.getElementById('chat-quick-replies');

  if (!btn || !box || !close || !sendBtn || !input || !messagesDiv) {
    console.error('Assistant: Không tìm thấy đủ phần tử HTML cần thiết.');
    return;
  }

  const baseUrl = window.APP_BASE_URL || '';
  const chatEndpoint = baseUrl + '/api/assistant/reply';
  const historyEndpoint = baseUrl + '/api/assistant/history';
  const clearEndpoint = baseUrl + '/api/assistant/clear';
  const greetingText =
    'Xin chào! Mình là trợ lý AI của SkyMode. Bạn cần tư vấn mẫu sản phẩm, chọn size hay kiểm tra mã giảm giá nào không?';

  let historyLoaded = false;
  let sending = false;

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function renderFormattedText(element, text, allowRichFormat) {
    if (!allowRichFormat) {
      element.textContent = text;
      return;
    }

    let safe = escapeHtml(text);

    // Chuyển link Markdown nội bộ [Tên sản phẩm](/product-detail?slug=...) thành thẻ <a> an toàn
    safe = safe.replace(/\[([^\]]+)\]\((\/[^\s)]+)\)/g, function (_m, label, path) {
      const cleanPath = path.replace(/&amp;/g, '&');
      if (cleanPath.startsWith('//')) {
        return label;
      }
      return (
        '<a href="' +
        escapeHtml(baseUrl + cleanPath) +
        '" class="chat-product-link">' +
        label +
        '</a>'
      );
    });

    // Chuyển **in đậm**
    safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

    element.innerHTML = safe;
  }

  function addMessage(text, type) {
    const msg = document.createElement('div');
    msg.className = 'chat-message ' + type;
    renderFormattedText(msg, text, type === 'bot');
    messagesDiv.appendChild(msg);
    messagesDiv.scrollTop = messagesDiv.scrollHeight;
    return msg;
  }

  async function loadHistoryIfNeeded() {
    if (historyLoaded) return;
    historyLoaded = true;

    try {
      const res = await fetch(historyEndpoint, {
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data.messages) && data.messages.length > 0) {
          messagesDiv.innerHTML = '';
          data.messages.forEach(function (item) {
            const roleType = item.role === 'user' ? 'user' : 'bot';
            addMessage(String(item.text || ''), roleType);
          });
          return;
        }
      }
    } catch {
      // Fallback sang lời chào mặc định nếu tải lịch sử gặp lỗi mạng
    }

    if (messagesDiv.children.length === 0) {
      addMessage(greetingText, 'bot');
    }
  }

  function toggleBox() {
    box.classList.toggle('hidden');

    if (!box.classList.contains('hidden')) {
      input.focus();
      loadHistoryIfNeeded();
    }
  }

  btn.addEventListener('click', toggleBox);
  close.addEventListener('click', toggleBox);

  if (clearBtn) {
    clearBtn.addEventListener('click', async function () {
      if (sending) return;
      try {
        await fetch(clearEndpoint, { method: 'POST' });
      } catch {
        // Bỏ qua lỗi mạng khi reset giao diện
      }
      messagesDiv.innerHTML = '';
      addMessage(greetingText, 'bot');
      historyLoaded = true;
      input.focus();
    });
  }

  async function sendMessage(presetText) {
    const text = (typeof presetText === 'string' ? presetText : input.value).trim();

    if (!text || sending) return;

    if (typeof presetText !== 'string') {
      input.value = '';
    }
    addMessage(text, 'user');
    sending = true;
    sendBtn.disabled = true;

    const loading = addMessage('Đang trả lời...', 'bot');

    try {
      const response = await fetch(chatEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({ message: text }),
      });

      const raw = await response.text();
      let data;

      try {
        data = JSON.parse(raw);
      } catch {
        throw new Error('Máy chủ không trả về JSON hợp lệ. Kiểm tra PHP và cấu hình ứng dụng.');
      }

      if (!response.ok) {
        throw new Error(data.error || `Yêu cầu thất bại (HTTP ${response.status}).`);
      }

      if (typeof data.reply !== 'string' || !data.reply.trim()) {
        throw new Error(data.error || 'Chatbot chưa trả về câu trả lời.');
      }

      renderFormattedText(loading, data.reply, true);
      messagesDiv.scrollTop = messagesDiv.scrollHeight;
    } catch (error) {
      console.error('Assistant error:', error);
      loading.textContent = 'Không thể trả lời: ' + error.message;
    } finally {
      sending = false;
      sendBtn.disabled = false;
      input.focus();
    }
  }

  if (quickReplies) {
    quickReplies.querySelectorAll('.chat-quick-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        const promptText = chip.dataset.prompt || chip.textContent || '';
        sendMessage(promptText);
      });
    });
  }

  sendBtn.addEventListener('click', function () {
    sendMessage();
  });

  input.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && !event.isComposing) {
      event.preventDefault();
      sendMessage();
    }
  });
});
