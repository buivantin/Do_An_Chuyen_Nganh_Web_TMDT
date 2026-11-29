const CHANNEL_NAME = "bookhouse_realtime_bus";
const STORAGE_PREFIX = "bh_rt_event_";

/**
 * Phát sự kiện real-time tới tất cả các tab đang mở của ứng dụng
 */
export function broadcastAppEvent(eventName, payload = {}) {
  const message = {
    event: eventName,
    payload,
    timestamp: Date.now(),
    nonce: Math.random().toString(36).slice(2, 8),
  };

  try {
    if (typeof BroadcastChannel !== "undefined") {
      const channel = new BroadcastChannel(CHANNEL_NAME);
      channel.postMessage(message);
      channel.close();
    }
  } catch {
    // Bỏ qua nếu trình duyệt chặn BroadcastChannel
  }

  // Fallback qua localStorage để đảm bảo mọi trình duyệt đều nhận được sự kiện cross-tab
  try {
    const key = `${STORAGE_PREFIX}${eventName}`;
    localStorage.setItem(key, JSON.stringify(message));
    localStorage.removeItem(key);
  } catch {
    // Bỏ qua lỗi quota storage
  }
}

/**
 * Lắng nghe sự kiện real-time từ các tab khác hoặc từ chính tab hiện tại
 */
export function subscribeAppEvent(eventNames, handler) {
  const targets = Array.isArray(eventNames) ? eventNames : [eventNames];
  let channel = null;

  const dispatchIfMatch = (msg) => {
    if (!msg || !targets.includes(msg.event)) return;
    handler(msg.payload || {}, msg.event);
  };

  try {
    if (typeof BroadcastChannel !== "undefined") {
      channel = new BroadcastChannel(CHANNEL_NAME);
      channel.onmessage = (e) => dispatchIfMatch(e.data);
    }
  } catch {
    channel = null;
  }

  const handleStorage = (e) => {
    if (!e.key || !e.key.startsWith(STORAGE_PREFIX) || !e.newValue) return;
    try {
      const parsed = JSON.parse(e.newValue);
      dispatchIfMatch(parsed);
    } catch {
      // Bỏ qua dữ liệu không hợp lệ
    }
  };

  window.addEventListener("storage", handleStorage);

  return () => {
    if (channel) {
      channel.close();
    }
    window.removeEventListener("storage", handleStorage);
  };
}