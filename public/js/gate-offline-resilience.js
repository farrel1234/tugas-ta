(function (global) {
    'use strict';

    const DB_NAME = 'SmartGateOfflineDB';
    const DB_VERSION = 1;
    const STORES = {
        MEMBERS: 'members_cache',
        SETTINGS: 'settings_cache',
        QUEUE: 'offline_queue',
        COOLDOWNS: 'local_cooldowns',
    };

    const state = {
        db: null,
        memberIndex: new Map(), // lowercase card_id/nim -> member object
        settings: {
            cooldown_seconds: 30,
            max_tank_capacity: 400,
            gate_mode: 'normal',
            ticker_messages: [],
            emergency_active: false,
            emergency_message: null,
        },
        isSyncingQueue: false,
        callbacks: {
            onStatusChange: null,
            onSynced: null,
            onSettingsUpdated: null,
        },
    };

    function generateUuidV4() {
        if (global.crypto && typeof global.crypto.randomUUID === 'function') {
            return global.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            const r = (Math.random() * 16) | 0;
            const v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function openDb() {
        if (state.db) return Promise.resolve(state.db);
        if (!('indexedDB' in global)) {
            return Promise.reject(new Error('IndexedDB tidak didukung browser ini.'));
        }

        return new Promise((resolve, reject) => {
            const req = global.indexedDB.open(DB_NAME, DB_VERSION);

            req.onupgradeneeded = function (event) {
                const db = event.target.result;
                if (!db.objectStoreNames.contains(STORES.MEMBERS)) {
                    db.createObjectStore(STORES.MEMBERS, { keyPath: 'card_id' });
                }
                if (!db.objectStoreNames.contains(STORES.SETTINGS)) {
                    db.createObjectStore(STORES.SETTINGS, { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains(STORES.QUEUE)) {
                    db.createObjectStore(STORES.QUEUE, { keyPath: 'client_event_id' });
                }
                if (!db.objectStoreNames.contains(STORES.COOLDOWNS)) {
                    db.createObjectStore(STORES.COOLDOWNS, { keyPath: 'card_key' });
                }
            };

            req.onsuccess = function (event) {
                state.db = event.target.result;
                resolve(state.db);
            };

            req.onerror = function (event) {
                reject(event.target.error || new Error('Gagal membuka IndexedDB'));
            };
        });
    }

    function idbPut(storeName, value) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readwrite');
            const store = tx.objectStore(storeName);
            store.put(value);
            tx.oncomplete = () => resolve(value);
            tx.onerror = () => reject(tx.error);
        }));
    }

    function idbGet(storeName, key) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).get(key);
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        }));
    }

    function idbGetAll(storeName) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readonly');
            const req = tx.objectStore(storeName).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        }));
    }

    function idbDelete(storeName, key) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(storeName, 'readwrite');
            tx.objectStore(storeName).delete(key);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        }));
    }

    function idbReplaceAllMembers(members) {
        return openDb().then((db) => new Promise((resolve, reject) => {
            const tx = db.transaction(STORES.MEMBERS, 'readwrite');
            const store = tx.objectStore(STORES.MEMBERS);
            store.clear();
            (members || []).forEach((m) => {
                if (m && m.card_id) {
                    store.put(m);
                }
            });
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        }));
    }

    function rebuildMemberIndex(members) {
        state.memberIndex.clear();
        (members || []).forEach((m) => {
            if (!m) return;
            if (m.card_id) state.memberIndex.set(String(m.card_id).trim().toLowerCase(), m);
            if (m.kode_kartu) state.memberIndex.set(String(m.kode_kartu).trim().toLowerCase(), m);
            if (m.nim) state.memberIndex.set(String(m.nim).trim().toLowerCase(), m);
        });
    }

    function evaluateExpiryLocal(expiredAtStr) {
        if (!expiredAtStr) {
            return {
                code: 'active',
                level: 'none',
                days_remaining: null,
                is_expired: false,
                should_warn: false,
                badge_label: 'Aktif',
                message: null,
            };
        }

        const now = new Date();
        const todayUtc = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

        const parts = String(expiredAtStr).slice(0, 10).split('-');
        if (parts.length !== 3) {
            return { code: 'active', level: 'none', days_remaining: null, is_expired: false, should_warn: false, badge_label: 'Aktif', message: null };
        }
        const expUtc = Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        const daysRemaining = Math.round((expUtc - todayUtc) / 86400000);

        if (daysRemaining <= 0) {
            return {
                code: 'expired',
                level: 'expired',
                days_remaining: daysRemaining,
                is_expired: true,
                should_warn: false,
                badge_label: 'Expired',
                message: 'Masa aktif kartu telah habis. Silakan perpanjang di meja layanan.',
            };
        }
        if (daysRemaining <= 7) {
            return {
                code: 'H-7',
                level: 'danger',
                days_remaining: daysRemaining,
                is_expired: false,
                should_warn: true,
                badge_label: 'H-7',
                message: `Masa aktif kartu berakhir dalam ${daysRemaining} hari — silakan perpanjang di meja layanan.`,
            };
        }
        if (daysRemaining <= 14) {
            return {
                code: 'H-14',
                level: 'warning',
                days_remaining: daysRemaining,
                is_expired: false,
                should_warn: true,
                badge_label: 'H-14',
                message: `Masa aktif kartu berakhir dalam ${daysRemaining} hari — silakan perpanjang di meja layanan.`,
            };
        }
        if (daysRemaining <= 30) {
            return {
                code: 'H-30',
                level: 'info',
                days_remaining: daysRemaining,
                is_expired: false,
                should_warn: true,
                badge_label: 'H-30',
                message: `Masa aktif kartu berakhir dalam ${daysRemaining} hari — silakan perpanjang di meja layanan.`,
            };
        }

        return {
            code: 'active',
            level: 'none',
            days_remaining: daysRemaining,
            is_expired: false,
            should_warn: false,
            badge_label: 'Aktif',
            message: null,
        };
    }

    function resolveProdiFromCodeLocal(code) {
        const digits = String(code || '').replace(/\D+/g, '');
        if (digits.length < 3) return 'Lainnya / Non-Mahasiswa';
        const prefix = digits.slice(0, 3);
        const map = {
            '331': 'D3 Teknik Informatika',
            '431': 'D4 Teknik Multimedia dan Jaringan',
            '432': 'D4 Animasi',
            '433': 'D4 Rekayasa Keamanan Siber',
            '434': 'D4 Teknologi Rekayasa Perangkat Lunak',
            '435': 'D4 Teknologi Geomatika',
            '436': 'D4 Teknologi Rekayasa Multimedia',
            '311': 'D3 Akuntansi',
            '411': 'D4 Akuntansi Manajerial',
            '412': 'D4 Administrasi Bisnis Terapan',
            '413': 'D4 Logistik Perdagangan Internasional',
            '321': 'D3 Teknik Elektronika Manufaktur',
            '322': 'D3 Teknik Instrumentasi',
            '421': 'D4 Teknik Mekatronika',
            '422': 'D4 Teknik Robotika',
            '423': 'D4 Teknologi Rekayasa Elektronika',
            '424': 'D4 Teknologi Rekayasa Pembangkit Energi',
            '341': 'D3 Teknik Mesin',
            '342': 'D3 Teknik Perencanaan dan Konstruksi Kapal',
            '441': 'D4 Teknologi Rekayasa Konstruksi Perkapalan',
            '442': 'D4 Teknologi Rekayasa Pengelasan dan Fabrikasi',
            '443': 'D4 Teknologi Rekayasa Metalurgi',
        };
        return map[prefix] || 'Lainnya / Non-Mahasiswa';
    }

    async function notifyStatus(modeHint = null) {
        let pending = 0;
        try {
            const q = await idbGetAll(STORES.QUEUE);
            pending = q.length;
        } catch (e) {
            pending = 0;
        }

        let mode = modeHint;
        if (!mode) {
            mode = state.isSyncingQueue
                ? 'syncing'
                : (global.navigator.onLine ? 'online' : 'offline');
        }

        if (typeof state.callbacks.onStatusChange === 'function') {
            state.callbacks.onStatusChange({ mode, pending });
        }

        return pending;
    }

    async function loadCachedDataIntoMemory() {
        try {
            const members = await idbGetAll(STORES.MEMBERS);
            rebuildMemberIndex(members);
            const savedSettings = await idbGet(STORES.SETTINGS, 'current');
            if (savedSettings && savedSettings.value) {
                state.settings = Object.assign({}, state.settings, savedSettings.value);
            }
        } catch (err) {
            console.warn('[OfflineDB] Gagal memuat cache lokal:', err);
        }
    }

    async function updateSettingsFromServer(serverSettings) {
        if (!serverSettings || typeof serverSettings !== 'object') return;
        state.settings = Object.assign({}, state.settings, serverSettings);
        try {
            await idbPut(STORES.SETTINGS, { key: 'current', value: state.settings, updated_at: new Date().toISOString() });
        } catch (e) {}
        if (typeof state.callbacks.onSettingsUpdated === 'function') {
            state.callbacks.onSettingsUpdated(state.settings);
        }
    }

    async function syncSnapshot() {
        if (!global.navigator.onLine) {
            await notifyStatus('offline');
            return false;
        }

        try {
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 5000);
            const res = await fetch('/api/kiosk/offline-snapshot', {
                headers: { 'Accept': 'application/json' },
                signal: controller.signal,
            });
            clearTimeout(timer);

            if (!res.ok) throw new Error('Snapshot HTTP ' + res.status);
            const data = await res.json();

            if (Array.isArray(data.members)) {
                await idbReplaceAllMembers(data.members);
                rebuildMemberIndex(data.members);
            }
            if (data.settings) {
                await updateSettingsFromServer(data.settings);
            }
            await notifyStatus('online');
            return true;
        } catch (err) {
            console.warn('[OfflineDB] Gagal sync snapshot:', err);
            await notifyStatus(global.navigator.onLine ? 'online' : 'offline');
            return false;
        }
    }

    async function enqueueOfflineLog(cardId, status, prodi) {
        const entry = {
            client_event_id: generateUuidV4(),
            card_id: cardId,
            status: status,
            prodi: prodi || resolveProdiFromCodeLocal(cardId),
            scanned_at: new Date().toISOString(),
            synced: false,
        };
        await idbPut(STORES.QUEUE, entry);
        await notifyStatus(global.navigator.onLine ? null : 'offline');
        return entry;
    }

    async function processOfflineScan(rawCode) {
        const cleanCode = String(rawCode || '').trim();
        if (!cleanCode) return null;

        await loadCachedDataIntoMemory();

        const settings = state.settings || {};
        const gateMode = settings.gate_mode || 'normal';
        const cooldownSeconds = Math.max(0, Number(settings.cooldown_seconds ?? 30));
        const lookupKey = cleanCode.toLowerCase();
        const member = state.memberIndex.get(lookupKey) || null;
        const resolvedProdi = member ? (member.prodi || resolveProdiFromCodeLocal(member.nim)) : resolveProdiFromCodeLocal(cleanCode);

        // 1. Mode Terkunci
        if (gateMode === 'locked') {
            await enqueueOfflineLog(cleanCode, 'Ditolak (Gerbang Terkunci)', resolvedProdi);
            return {
                color: 'red',
                name: member ? member.nama : 'Akses Ditahan',
                prodi: resolvedProdi,
                gate_mode: gateMode,
                message: 'Gerbang Sedang Dikunci oleh Admin',
                offline: true,
            };
        }

        // 2. Mode Event Bebas Masuk
        if (gateMode === 'event_free') {
            await enqueueOfflineLog(cleanCode, 'Bisa Masuk', resolvedProdi);
            const reminder = member ? evaluateExpiryLocal(member.expired_at) : null;
            return {
                color: 'green',
                name: member ? member.nama : 'Pengunjung Event',
                prodi: resolvedProdi,
                gate_mode: gateMode,
                message: 'Mode Event — Silakan Masuk',
                expiry_reminder: (reminder && reminder.should_warn) ? reminder : null,
                offline: true,
            };
        }

        // 3. Mode Normal - Belum Terdaftar
        if (!member) {
            await enqueueOfflineLog(cleanCode, 'Belum Daftar', resolvedProdi);
            return {
                color: 'red',
                name: 'Tidak Dikenal',
                prodi: resolvedProdi,
                gate_mode: gateMode,
                message: 'Belum Terdaftar',
                offline: true,
            };
        }

        // 4. Cek Local Cooldown (Anti-Passback Offline)
        const cooldownKey = String(member.card_id || cleanCode).toLowerCase();
        if (cooldownSeconds > 0) {
            const lastCd = await idbGet(STORES.COOLDOWNS, cooldownKey);
            if (lastCd && lastCd.last_tap_ms) {
                const elapsedSec = Math.floor((Date.now() - Number(lastCd.last_tap_ms)) / 1000);
                if (elapsedSec < cooldownSeconds) {
                    await enqueueOfflineLog(cleanCode, 'rejected_cooldown', resolvedProdi);
                    return {
                        color: 'orange',
                        name: member.nama,
                        prodi: resolvedProdi,
                        gate_mode: gateMode,
                        message: `Kartu baru saja digunakan. Tunggu ${cooldownSeconds} detik!`,
                        offline: true,
                    };
                }
            }
        }

        // 4b. Cek Tunda Keanggotaan (LULUS / Alumni -> Arahan Mengisi Daftar Tamu)
        if (member.is_suspended) {
            const note = String(member.membership_note || '').trim();
            const isLulus = /lulus|alumni/i.test(note);
            await enqueueOfflineLog(cleanCode, 'Ditunda (Tamu/Alumni)', resolvedProdi);
            return {
                color: 'orange',
                status_type: 'suspended',
                is_suspended: true,
                membership_note: note || null,
                name: member.nama,
                prodi: resolvedProdi,
                gate_mode: gateMode,
                message: isLulus ? 'Anda Sudah Lulus' : (note ? `Keanggotaan Ditunda (${note})` : 'Keanggotaan Ditunda'),
                subtext: isLulus
                    ? 'Anda sudah lulus / alumni sehingga keanggotaan ditunda. Silakan mengisi daftar tamu.'
                    : `Status keanggotaan Anda ditunda${note ? ' (' + note + ')' : ''}. Silakan mengisi daftar tamu.`,
                offline: true,
            };
        }

        // 5. Cek Masa Berlaku (Expired / H-7 / H-14 / H-30)
        const expiryEval = evaluateExpiryLocal(member.expired_at);
        if (expiryEval.is_expired) {
            await enqueueOfflineLog(cleanCode, 'Belum Perpanjang', resolvedProdi);
            return {
                color: 'gray',
                name: member.nama,
                prodi: resolvedProdi,
                gate_mode: gateMode,
                message: 'Belum Perpanjang',
                offline: true,
            };
        }

        // 6. Valid Bisa Masuk (Offline)
        await idbPut(STORES.COOLDOWNS, {
            card_key: cooldownKey,
            last_tap_ms: Date.now(),
        });
        await enqueueOfflineLog(cleanCode, 'Bisa Masuk', resolvedProdi);

        return {
            color: 'green',
            name: member.nama,
            prodi: resolvedProdi,
            gate_mode: gateMode,
            message: 'Silakan Masuk',
            expiry_reminder: expiryEval.should_warn ? expiryEval : null,
            offline: true,
        };
    }

    async function syncOfflineQueue() {
        if (state.isSyncingQueue || !global.navigator.onLine) {
            await notifyStatus(global.navigator.onLine ? null : 'offline');
            return false;
        }

        let queue = [];
        try {
            queue = await idbGetAll(STORES.QUEUE);
        } catch (e) {
            return false;
        }

        if (!queue.length) {
            await notifyStatus('online');
            return true;
        }

        state.isSyncingQueue = true;
        await notifyStatus('syncing');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const batch = queue.slice(0, 100);

            const res = await fetch('/api/kiosk/sync-offline-logs', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ logs: batch }),
            });

            if (!res.ok) {
                throw new Error('Sync failed HTTP ' + res.status);
            }

            const data = await res.json();
            const syncedIds = Array.isArray(data.synced_ids) ? data.synced_ids : [];
            for (const eventId of syncedIds) {
                await idbDelete(STORES.QUEUE, eventId);
            }

            state.isSyncingQueue = false;
            await notifyStatus('online');
            if (typeof state.callbacks.onSynced === 'function' && syncedIds.length > 0) {
                state.callbacks.onSynced(data);
            }
            return true;
        } catch (err) {
            console.warn('[OfflineDB] Gagal sync antrean offline:', err);
            state.isSyncingQueue = false;
            await notifyStatus(global.navigator.onLine ? 'online' : 'offline');
            return false;
        }
    }

    async function getPendingCount() {
        try {
            const q = await idbGetAll(STORES.QUEUE);
            return q.length;
        } catch (e) {
            return 0;
        }
    }

    async function init(callbacks = {}) {
        state.callbacks = Object.assign({}, state.callbacks, callbacks);
        try {
            await openDb();
            await loadCachedDataIntoMemory();
        } catch (e) {
            console.warn('[OfflineDB] Init warning:', e);
        }

        await notifyStatus();

        if (global.navigator.onLine) {
            syncSnapshot();
            syncOfflineQueue();
        }

        global.addEventListener('online', function () {
            notifyStatus('syncing');
            syncOfflineQueue();
            syncSnapshot();
        });

        global.addEventListener('offline', function () {
            notifyStatus('offline');
        });
    }

    global.GateOfflineResilience = {
        init,
        syncSnapshot,
        processOfflineScan,
        syncOfflineQueue,
        getPendingCount,
        updateSettingsFromServer,
    };
})(window);
