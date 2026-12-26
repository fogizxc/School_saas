import type { RealtimeConfig, RealtimeFrameEvent } from '../types/erp';

export type ConnectionState = 'connected' | 'connecting' | 'polling' | 'disconnected';

interface PusherPacket {
  event: string;
  channel?: string;
  data?: unknown;
}

/**
 * Native WebSocket client speaking Laravel Reverb / Pusher Protocol v7 directly.
 * Automatically authenticates private tenant channels via Bearer token and reconnects cleanly.
 */
export class ReverbRealtimeClient {
  private ws: WebSocket | null = null;
  private retryTimer: ReturnType<typeof setTimeout> | null = null;
  private heartbeatTimer: ReturnType<typeof setInterval> | null = null;
  private retryDelayMs = 1000;
  private disposed = false;

  constructor(
    private readonly getBearerToken: () => string | null,
    private readonly onStatusChange: (status: ConnectionState) => void,
    private readonly onRealtimeEvent: (event: RealtimeFrameEvent) => void,
  ) {}

  connect(config: RealtimeConfig): void {
    this.disconnect();
    this.disposed = false;

    if (!config.enabled || !config.ws_url) {
      this.onStatusChange('polling');
      return;
    }

    this.onStatusChange('connecting');

    try {
      const socket = new WebSocket(config.ws_url);
      this.ws = socket;

      socket.onopen = () => {
        this.retryDelayMs = 1000;
        this.heartbeatTimer = setInterval(() => {
          if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(JSON.stringify({ event: 'pusher:ping', data: {} }));
          }
        }, 25000);
      };

      socket.onmessage = async (msg) => {
        try {
          const pkt = JSON.parse(String(msg.data)) as PusherPacket;
          if (pkt.event === 'pusher:connection_established') {
            const payload = typeof pkt.data === 'string' ? JSON.parse(pkt.data) : (pkt.data as any);
            const socketId = payload?.socket_id;
            if (socketId) {
              await this.subscribePrivateChannels(socketId, config);
            }
            this.onStatusChange('connected');
          } else if (pkt.event === 'campus.updated') {
            const data = (typeof pkt.data === 'string' ? JSON.parse(pkt.data) : pkt.data) as RealtimeFrameEvent;
            this.onRealtimeEvent(data);
          }
        } catch {
          // Ignore malformed control frames
        }
      };

      socket.onerror = () => {
        this.onStatusChange('polling');
      };

      socket.onclose = () => {
        this.clearHeartbeat();
        if (!this.disposed) {
          this.onStatusChange('polling');
          this.retryTimer = setTimeout(() => {
            this.retryDelayMs = Math.min(this.retryDelayMs * 1.5, 15000);
            this.connect(config);
          }, this.retryDelayMs);
        }
      };
    } catch {
      this.onStatusChange('polling');
    }
  }

  private async subscribePrivateChannels(socketId: string, config: RealtimeConfig): Promise<void> {
    const token = this.getBearerToken();
    if (!token || !config.channels.length) {
      return;
    }

    await Promise.all(
      config.channels.map(async (channelName) => {
        try {
          const resp = await fetch(config.auth_endpoint, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'Content-Type': 'application/json',
              Authorization: `Bearer ${token}`,
            },
            body: JSON.stringify({
              socket_id: socketId,
              channel_name: channelName,
            }),
          });
          if (!resp.ok) return;
          const authJson = (await resp.json()) as { auth?: string };
          if (authJson.auth && this.ws && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(
              JSON.stringify({
                event: 'pusher:subscribe',
                data: {
                  auth: authJson.auth,
                  channel: channelName,
                },
              }),
            );
          }
        } catch {
          // Individual channel auth error does not tear down socket
        }
      }),
    );
  }

  private clearHeartbeat(): void {
    if (this.heartbeatTimer) {
      clearInterval(this.heartbeatTimer);
      this.heartbeatTimer = null;
    }
  }

  disconnect(): void {
    this.disposed = true;
    this.clearHeartbeat();
    if (this.retryTimer) {
      clearTimeout(this.retryTimer);
      this.retryTimer = null;
    }
    if (this.ws) {
      try {
        this.ws.close();
      } catch {
        // Ignore close errors
      }
      this.ws = null;
    }
    this.onStatusChange('disconnected');
  }
}
