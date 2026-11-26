/**
 * KontrakanKu - High Performance Zero-Refresh Realtime Engine
 * Features:
 * 1. BroadcastChannel: Instant 0ms synchronization across open tabs & desktop PWA windows.
 * 2. Adaptive Server-Sent Events (SSE) + Live Pulse Heartbeat: Sub-second device-to-device sync.
 * 3. Live DOM updates (Avatar, User Status, Notification Bell Counter, Communal Needs).
 * 4. Synthetic Web Audio Chime (Zero mp3 dependency).
 * 5. Modern Floating Toast Alerts without page reload.
 */

(function() {
    'use strict';

    // Global state
    let lastEventId = 0;
    let isConnected = false;
    let sseSource = null;
    let pollTimer = null;
    let currentUid = document.body?.dataset?.userUid || '';
    let currentHouseId = document.body?.dataset?.houseId || '';
    
    // 1. Cross-Tab / Desktop PWA Instant Sync Channel
    let broadcastChannel = null;
    if (typeof window.BroadcastChannel === 'function') {
        try {
            broadcastChannel = new BroadcastChannel('kontrakanku_realtime');
            broadcastChannel.onmessage = function(e) {
                if (e.data) handleRealtimeEvent(e.data, false);
            };
        } catch (err) {
            console.warn('[Realtime] BroadcastChannel unavailable:', err);
        }
    }

    // 2. Pure Web Audio Synthesizer Chime
    function playChime() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            if (ctx.state === 'suspended') {
                ctx.resume();
            }
            const now = ctx.currentTime;

            // Tone 1: E6 (1318 Hz)
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(1318.5, now);
            gain1.gain.setValueAtTime(0.06, now);
            gain1.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(now);
            osc1.stop(now + 0.35);

            // Tone 2: A6 (1760 Hz)
            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(1760.0, now + 0.1);
            gain2.gain.setValueAtTime(0.08, now + 0.1);
            gain2.gain.exponentialRampToValueAtTime(0.0001, now + 0.5);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(now + 0.1);
            osc2.stop(now + 0.5);
        } catch (e) {}
    }

    // 3. Floating Toast Notification Alert (Anti-Stacking Singleton / Queue)
    let activeToastTimeout = null;
    let lastToastFingerprint = '';
    let lastToastTimestamp = 0;

    function showToast(title, message, actionUrl, type) {
        // Anti-spam / duplicate guard (same title + message within 3 seconds)
        const fingerprint = `${title}|${message}|${actionUrl}`;
        const now = Date.now();
        if (fingerprint === lastToastFingerprint && (now - lastToastTimestamp) < 3000) {
            return;
        }
        lastToastFingerprint = fingerprint;
        lastToastTimestamp = now;

        let container = document.getElementById('realtime-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'realtime-toast-container';
            container.className = 'fixed top-4 right-4 z-[9999] pointer-events-none max-w-sm w-full px-3';
            document.body.appendChild(container);
        }

        // Anti-stacking guarantee: if a toast is already visible, immediately dismiss it smoothly
        const existingToasts = container.querySelectorAll('.realtime-toast-item');
        existingToasts.forEach(t => {
            if (t._dismissTimer) clearTimeout(t._dismissTimer);
            t.style.opacity = '0';
            t.style.transform = 'translateY(-10px) scale(0.95)';
            setTimeout(() => { if (t.parentNode) t.parentNode.removeChild(t); }, 200);
        });

        const toast = document.createElement('div');
        toast.className = 'realtime-toast-item pointer-events-auto transform translate-y-[-10px] opacity-0 transition-all duration-300 ease-out p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/90 dark:border-zinc-800 shadow-2xl flex items-start gap-3 text-xs text-zinc-800 dark:text-zinc-200';
        
        let iconHtml = '<i data-lucide="bell" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>';
        if (type === 'DUTY_TURN' || type === 'needs:updated') {
            iconHtml = '<i data-lucide="shopping-cart" class="w-4 h-4 text-amber-600 dark:text-amber-400"></i>';
        } else if (type === 'PAYMENT_CONFIRMED' || type === 'finance:settlement_confirmed') {
            iconHtml = '<i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>';
        }

        toast.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/60 dark:border-emerald-800 flex items-center justify-center flex-shrink-0 mt-0.5">
                ${iconHtml}
            </div>
            <div class="flex-1 min-w-0 pr-1">
                <div class="flex items-center justify-between gap-1">
                    <h4 class="font-bold text-zinc-900 dark:text-zinc-100 text-xs truncate">${escapeHtml(title || 'Notifikasi Baru')}</h4>
                    <span class="text-[9px] font-mono font-semibold text-emerald-600 dark:text-emerald-400">Baru Saja</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5 leading-snug line-clamp-2">${escapeHtml(message || '')}</p>
                ${actionUrl ? `<a href="${escapeHtml(actionUrl)}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 mt-1.5">Buka Rincian <i data-lucide="arrow-right" class="w-3 h-3"></i></a>` : ''}
            </div>
            <button type="button" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 p-1 flex-shrink-0 cursor-pointer" title="Tutup Notifikasi">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        `;

        const dismiss = () => {
            if (toast._dismissTimer) {
                clearTimeout(toast._dismissTimer);
                toast._dismissTimer = null;
            }
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px) scale(0.95)';
            setTimeout(() => { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 250);
        };

        const closeBtn = toast.querySelector('button');
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            dismiss();
        });

        // Auto dismiss after 4 seconds
        toast._dismissTimer = setTimeout(dismiss, 4000);

        // Pause auto-dismiss timer on hover, resume on mouse leave
        toast.addEventListener('mouseenter', () => {
            if (toast._dismissTimer) clearTimeout(toast._dismissTimer);
        });
        toast.addEventListener('mouseleave', () => {
            toast._dismissTimer = setTimeout(dismiss, 2000);
        });

        container.appendChild(toast);
        if (window.lucide) window.lucide.createIcons();

        // Animate in
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0) scale(1)';
        });

        playChime();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // 4. Update all avatars in DOM in real-time
    function updateLiveAvatar(uid, avatarUrl) {
        if (!avatarUrl) return;

        // Update all elements targeting this user's avatar
        const avatarImages = document.querySelectorAll(`[data-user-avatar="${uid}"], img[alt*="Avatar"], img[alt*="Foto"]`);
        avatarImages.forEach(img => {
            if (img.tagName === 'IMG') {
                img.src = avatarUrl;
            }
        });

        // Update header & sidebar profile images if matching current user
        const headerAvatar = document.querySelector('header a[href="/profile"] img');
        if (headerAvatar) headerAvatar.src = avatarUrl;

        const sidebarAvatar = document.querySelector('aside a[href="/profile"] img');
        if (sidebarAvatar) sidebarAvatar.src = avatarUrl;

        const dashboardAvatar = document.querySelector('main img[alt*="Avatar"]');
        if (dashboardAvatar) dashboardAvatar.src = avatarUrl;
    }

    // 5. Handle incoming event (from SSE, Pulse, or BroadcastChannel)
    function handleRealtimeEvent(evt, shouldBroadcast = true) {
        if (!evt || !evt.event_type) return;

        const type = evt.event_type;
        const payload = evt.payload || {};

        // Dispatch window event for page-specific Alpine components
        window.dispatchEvent(new CustomEvent('kontrakan:realtime', { detail: evt }));
        window.dispatchEvent(new CustomEvent(type, { detail: payload }));

        // Broadcast to other open tabs on this device
        if (shouldBroadcast && broadcastChannel) {
            try { broadcastChannel.postMessage(evt); } catch (e) {}
        }

        // Specific Event Handlers
        if (type === 'user:avatar_updated' && payload.avatar_url) {
            updateLiveAvatar(payload.uid, payload.avatar_url);
            if (payload.uid === currentUid) {
                showToast('Foto Profil Diperbarui', 'Foto profil Anda berhasil disinkronkan secara realtime.', '/profile', type);
            }
        } else if (type === 'notification:new') {
            if (!payload.user_id || payload.user_id === currentUid) {
                // Increment unread count in notification bell
                const bellBadge = document.querySelector('[x-data="notificationSystem()"] span[x-show]');
                if (bellBadge) {
                    let cur = parseInt(bellBadge.textContent) || 0;
                    cur++;
                    bellBadge.textContent = cur > 9 ? '9+' : cur;
                    bellBadge.style.display = 'flex';
                }
                showToast(payload.title || 'Notifikasi Baru', payload.message || '', payload.action_url, type);
            }
        } else if (type === 'needs:updated') {
            // Only notify other members (purchaser already has on-page confirmation)
            if (evt.created_by && currentUid && evt.created_by === currentUid) {
                return;
            }
            showToast('Kebutuhan Kontrakan', `${payload.purchaser || 'Penghuni'} mencatat belanja: ${payload.name || ''}`, '/needs', type);
        } else if (type === 'finance:settlement_confirmed') {
            showToast('Pelunasan Dikonfirmasi', 'Pelunasan split bill telah dikonfirmasi lunas.', '/finance', type);
        }
    }

    // 6. Realtime Pulse Polling Engine (Adaptive & Battery Friendly)
    let isPulseActive = false;
    async function executePulse() {
        if (isPulseActive) return;
        isPulseActive = true;

        try {
            const url = `/api/realtime/pulse?last_event_id=${lastEventId}&t=${Date.now()}`;
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (res.status === 401) {
                stopRealtime();
                return;
            }

            if (res.ok) {
                const data = await res.json();
                if (data.success) {
                    const isFirstSync = (lastEventId === 0);
                    if (data.latest_event_id > lastEventId) {
                        lastEventId = data.latest_event_id;
                    }

                    // Process new events strictly if not first sync
                    if (!isFirstSync && Array.isArray(data.events) && data.events.length > 0) {
                        data.events.forEach(evt => handleRealtimeEvent(evt, true));
                    }

                    // Sync user avatar if changed
                    if (data.user && data.user.avatar_url) {
                        updateLiveAvatar(data.user.uid, data.user.avatar_url);
                    }

                    // Sync unread notification count
                    if (data.user && typeof data.user.unread_notifications === 'number') {
                        const bellBadge = document.querySelector('[x-data="notificationSystem()"] span[x-show]');
                        if (bellBadge) {
                            const cnt = data.user.unread_notifications;
                            bellBadge.textContent = cnt > 9 ? '9+' : cnt;
                            if (cnt > 0) {
                                bellBadge.style.display = 'flex';
                            } else {
                                bellBadge.style.display = 'none';
                            }
                        }
                    }
                }
            }
        } catch (err) {
            // Network issue, will retry on next cycle
        } finally {
            isPulseActive = false;
        }
    }

    function schedulePulse() {
        if (pollTimer) clearTimeout(pollTimer);
        // If tab is visible: pulse every 4 seconds. If hidden: pulse every 20 seconds.
        const interval = document.visibilityState === 'visible' ? 4000 : 20000;
        pollTimer = setTimeout(async () => {
            await executePulse();
            schedulePulse();
        }, interval);
    }

    // 7. Server-Sent Events (SSE) Stream with graceful fallback
    function startSSE() {
        if (!window.EventSource) {
            schedulePulse();
            return;
        }

        try {
            if (sseSource) sseSource.close();
            sseSource = new EventSource('/api/realtime/stream?last_event_id=' + lastEventId);

            sseSource.addEventListener('connected', (e) => {
                isConnected = true;
                const d = JSON.parse(e.data || '{}');
                if (d.initial_last_id) lastEventId = d.initial_last_id;
            });

            sseSource.addEventListener('user:avatar_updated', (e) => {
                handleRealtimeEvent(JSON.parse(e.data || '{}'), true);
            });

            sseSource.addEventListener('notification:new', (e) => {
                handleRealtimeEvent(JSON.parse(e.data || '{}'), true);
            });

            sseSource.addEventListener('needs:updated', (e) => {
                handleRealtimeEvent(JSON.parse(e.data || '{}'), true);
            });

            sseSource.addEventListener('finance:settlement_confirmed', (e) => {
                handleRealtimeEvent(JSON.parse(e.data || '{}'), true);
            });

            sseSource.addEventListener('cycle', (e) => {
                // Connection ended cleanly, will auto-reconnect via EventSource
            });

            sseSource.onerror = function() {
                // If SSE is blocked or terminates, fallback to pulse polling
                sseSource.close();
                sseSource = null;
                isConnected = false;
                schedulePulse();
            };
        } catch (e) {
            schedulePulse();
        }
    }

    function stopRealtime() {
        if (sseSource) {
            sseSource.close();
            sseSource = null;
        }
        if (pollTimer) {
            clearTimeout(pollTimer);
            pollTimer = null;
        }
    }

    // Handle tab visibility changes (wake up immediately when user focuses tab)
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            executePulse();
            schedulePulse();
        }
    });

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            currentUid = document.body?.dataset?.userUid || '';
            currentHouseId = document.body?.dataset?.houseId || '';
            executePulse().then(() => startSSE());
        });
    } else {
        currentUid = document.body?.dataset?.userUid || '';
        currentHouseId = document.body?.dataset?.houseId || '';
        executePulse().then(() => startSSE());
    }

    // Expose utility to window
    window.KontrakanRealtime = {
        toast: showToast,
        chime: playChime,
        pulse: executePulse,
        broadcast: function(eventType, payload) {
            handleRealtimeEvent({ event_type: eventType, payload }, true);
        }
    };
})();
