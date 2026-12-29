/**
 * Sắp lịch ĐGTC OFFLINE trên Gantt Lịch Sản Xuất (user 14/12/2026, nhóm quyền Offline SP Scheduler; Admin / Schedualer
 * cũng dùng được).
 *
 * ĐGTC Offline = ĐGTC (10) có ĐGSC (7) liền trước ở phòng Offline (room.secondary_online = 0): ĐGSC xong mới ra khu ĐGTC,
 * lõi sắp lịch tự động không xếp → người sắp lịch xếp tay theo lịch ĐGSC.
 *
 *  - Nút [Ghép cặp]: chỉ hiện phòng ĐGSC Offline và khu ĐGTC liên kết (room_links), mỗi nhóm = các phòng ĐGSC dùng chung
 *    khu ĐGTC + các khu đó (vd S63, S64, S65 → SP2-KV15, SP2-KV16); phòng chưa liên kết khu nào thì ẩn. Lô ĐGSC còn ĐGTC
 *    chưa có lịch mang huy hiệu 📦 cam (đã có khối nháp: tím).
 *    Biểu tượng ☑ trong nút: chọn hết lô ĐGSC đó. Khi bật, nút còn đếm ⚠ lô bị tự đẩy lùi và ⛔ lô thiếu định mức.
 *    (Nút "☰ Danh sách" + bảng lô ĐGTC Offline đã bỏ theo yêu cầu user 15/12/2026.)
 *  - Nút [Gợi ý ĐGTC]: lô đang chọn (ĐGSC ở phòng Offline / ĐGTC Offline trên lịch, hoặc khối nháp để gợi ý lại) →
 *    backend xếp vào khu liên kết trống sớm nhất sau khi ĐGSC xong (ca phòng, ngày nghỉ, ghép chiến dịch cùng TP liền
 *    nhau). Kết quả là KHỐI ĐGTC NHÁP trên Gantt (nằm trong "Thay đổi chưa lưu"), kéo chỉnh rồi bấm 💾 mới ghi.
 * Lịch ĐGTC Offline bị TỰ ĐẨY LÙI vì ĐGSC dời trễ mang nhãn "⚠ Bị đẩy lùi" (FullCalender eventDidMount).
 * Thiếu định mức ĐGTC (15/12/2026): lô không khu nào xếp được (state no_quota) → huy hiệu 📦 ĐỎ ở Ghép cặp (không vào ☑),
 * số đếm ⛔ trên nút Ghép cặp; lô không gợi ý vì thiếu định mức luôn hiện sẵn ở kết quả Gợi ý.
 * Nhãn treo "📦 ĐGTC thiếu định mức" / "⛔ Khu thiếu định mức" do FullCalender vẽ (sp_no_quota / offline_sp.no_quota).
 * Backend: App\Services\OfflineSecondaryService, route /Schedual/offline-sp/{status,suggest,apply}.
 *
 * FullCalender.jsx dùng giống WeighAssist:
 *   const offlineSp = useOfflineSp({ calendarRef, events, resources, authorization, selectedEvents, onSelect,
 *                                    pendingChanges, setPendingChanges, onGoto, onlineRoomSet, roomLinks, autoOn })
 *   offlineSp.draftEvents / classesFor / filterResources / splitChanges / saveDrafts / clearDrafts / on, lots
 *   <OfflineSpBar sp={offlineSp} />
 */
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import axios from 'axios';
import Swal from 'sweetalert2';

const DRAFT_COLOR = '#7c3aed';  // khối ĐGTC nháp
const CLEAN_COLOR = '#a1a2a2ff';
const NO_EVENTS = [];

const pad = (n) => String(n).padStart(2, '0');
const toDate = (s) => (s instanceof Date ? s : new Date(String(s).replace(' ', 'T')));
const hm = (s) => { if (!s) return ''; const d = toDate(s); return `${pad(d.getHours())}:${pad(d.getMinutes())} ${pad(d.getDate())}/${pad(d.getMonth() + 1)}`; };
const sqlTime = (s) => { const d = toDate(s); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`; };
const durText = (m) => (m >= 1440 ? `${Math.floor(m / 1440)} ngày ${Math.floor((m % 1440) / 60)}h` : m >= 60 ? `${Math.floor(m / 60)}h${pad(m % 60)}` : `${m}p`);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const planId = (id) => String(id).split('-')[0];
const parseJson = (data) => (typeof data === 'string' ? JSON.parse(data.replace(/^<!--.*?-->/, '').trim()) : data);

/** Khối gợi ý → 2 sự kiện nháp (ĐGTC + vệ sinh), cùng dạng sự kiện thật của getEvents */
const draftPair = (b) => {
  const lot = b.lot;
  const base = String(lot.id);
  const common = {
    plan_id: lot.id,
    resourceId: String(b.room_id),
    plan_master_id: lot.plan_master_id,
    stage_code: 10,
    finished: 0,
    submit: 0,
    process_code: `${lot.intermediate_code}_${lot.finished_product_code}_${b.room_id}`,
    code: lot.code,
    title_clearning: b.clearning_type,
    first_in_campaign: b.first_in_campaign,
    is_sp_draft: true,
    // eventAllow (Offline SP Scheduler): khu liên kết + không trước khi ĐGSC xong
    offline_sp: { ready: lot.primary_ready, primary_room_code: lot.primary_room_code, rooms: b.rooms || [], pushed_at: null },
  };
  return {
    base,
    block: b,
    events: [
      {
        ...common,
        id: `${base}-main`,
        title: '✎ ' + lot.title,
        start: b.start,
        end: b.end,
        color: DRAFT_COLOR,
        textColor: '#ffffff',
        is_clearning: false,
        subtitle: `Gợi ý ĐGTC Offline - CHƯA LƯU (bấm 💾 để lưu)\nĐGSC ${lot.primary_room_code} xong lúc ${hm(lot.primary_ready)}`
          + (lot.wait_minutes > 0 ? `, chờ khu ĐGTC ${durText(lot.wait_minutes)}` : '')
          + (b.first_in_campaign === 0 ? '\nNối chiến dịch với lô trước trong khu (lô trước VS-I)' : ''),
        violation_colors: [],
      },
      {
        ...common,
        id: `${base}-cleaning`,
        title: b.clearning_type,
        start: b.start_clearning,
        end: b.end_clearning,
        color: CLEAN_COLOR,
        textColor: '#ffffff',
        is_clearning: true,
      },
    ],
  };
};

export function useOfflineSp({ calendarRef, events, resources, authorization, selectedEvents, onSelect, pendingChanges, setPendingChanges, onGoto, onlineRoomSet, roomLinks, autoOn }) {
  const [on, setOn] = useState(false);
  const [lots, setLots] = useState(null);   // danh sách từ /offline-sp/status
  const [drafts, setDrafts] = useState([]); // [{ base, block, events }]
  // 29/12/2026: thanh ĐGSC Offline đang thực thi / chờ xác nhận (is_running, không phải khối lịch thường nên không vào
  // selectedEvents) được bấm chọn riêng: Map id thanh → [id stage_plan ĐGSC]
  const [runPicks, setRunPicks] = useState(() => new Map());
  const reqRef = useRef(0);

  // Offline SP Scheduler: mở sẵn chế độ ghép cặp một lần khi vào trang
  const autoDone = useRef(false);
  useEffect(() => {
    if (autoOn && !autoDone.current) { autoDone.current = true; setOn(true); }
  }, [autoOn]);

  /* ---------------- Phòng ĐGSC Offline + khu ĐGTC liên kết ---------------- */
  const topRes = useMemo(() => (resources || []).filter((r) => !r.is_personnel_sub && !r.parentId), [resources]);
  const offlineRooms = useMemo(() => topRes
    .filter((r) => Number(r.stage_code) === 7 && !onlineRoomSet?.has(String(r.id)))
    .sort((a, b) => (Number(a.order_by) || 0) - (Number(b.order_by) || 0)), [topRes, onlineRoomSet]);
  const linkedOf = useMemo(() => {
    const m = new Map();
    const secIds = new Set(topRes.filter((r) => Number(r.stage_code) === 10).map((r) => String(r.id)));
    (roomLinks || []).forEach((l) => {
      const src = String(l.source_room_id);
      const tgt = String(l.target_room_id);
      if (!secIds.has(tgt)) return;
      if (!m.has(src)) m.set(src, []);
      if (!m.get(src).includes(tgt)) m.get(src).push(tgt);
    });
    return m;
  }, [topRes, roomLinks]);
  // Xem ghép cặp: gom phòng ĐGSC Offline dùng chung khu ĐGTC thành MỘT nhóm (vd S63, S64, S65 → SP2-KV15, SP2-KV16),
  // trong nhóm: các phòng ĐGSC rồi các khu ĐGTC. Phòng chưa liên kết khu nào thì không hiện (user 15/12/2026).
  // Map id phòng → { order, group } (group = nhãn nhóm, ghi đè stage_name của resourceGroupField)
  const pairOrder = useMemo(() => {
    const code = new Map(topRes.map((r) => [String(r.id), r.code || r.title]));
    const comp = [];  // [{ pri: Set, sec: Set }]
    offlineRooms.forEach((r) => {
      const id = String(r.id);
      const sec = linkedOf.get(id) || [];
      if (!sec.length) return;
      const hit = comp.filter((c) => sec.some((t) => c.sec.has(t)));
      const merged = { pri: new Set([id]), sec: new Set(sec) };
      hit.forEach((c) => { c.pri.forEach((x) => merged.pri.add(x)); c.sec.forEach((x) => merged.sec.add(x)); comp.splice(comp.indexOf(c), 1); });
      comp.push(merged);
    });
    const order = new Map();
    let i = 0;
    const pad2 = (n) => String(n).padStart(2, '0');
    comp.forEach((c, k) => {
      const group = `📦 ${pad2(k + 1)} · ${[...c.pri].map((x) => code.get(x)).join(', ')} → ${[...c.sec].map((x) => code.get(x)).join(', ')}`;
      [...c.pri, ...c.sec].forEach((x) => order.set(x, { order: i++, group }));
    });
    return order;
  }, [topRes, offlineRooms, linkedOf]);
  const available = offlineRooms.length > 0;

  /* ---------------- Trạng thái ---------------- */
  const loadStatus = useCallback(async () => {
    const req = ++reqRef.current;
    try {
      const { data } = await axios.post('/Schedual/offline-sp/status');
      if (req !== reqRef.current) return;
      setLots(parseJson(data).lots || []);
    } catch (e) {
      console.error('offline-sp/status', e);
    }
  }, []);

  useEffect(() => {
    if (!available || !on) { reqRef.current++; if (!on) setLots(null); return undefined; }
    const timer = setTimeout(loadStatus, 250);
    return () => clearTimeout(timer);
  }, [available, on, events, loadStatus]);

  /* ---------------- Khối nháp ---------------- */
  const draftIds = useMemo(() => new Set(drafts.flatMap((d) => d.events.map((e) => e.id))), [drafts]);
  const pendingRef = useRef(pendingChanges);
  pendingRef.current = pendingChanges;

  const placed = useCallback(() => {
    if (!drafts.length) return NO_EVENTS;
    const moved = new Map((pendingRef.current || []).filter((p) => draftIds.has(String(p.id))).map((p) => [String(p.id), p]));
    return drafts.flatMap((d) => d.events.map((e) => {
      const p = moved.get(e.id);
      return p ? { ...e, start: p.start, end: p.end, resourceId: p.resourceId != null ? String(p.resourceId) : e.resourceId } : e;
    }));
  }, [drafts, draftIds]);

  // Chỉ dựng lại khi thêm / bỏ nháp hoặc lịch tải lại (xem WeighAssist: tránh FullCalendar nạp lại mất kéo thả chưa lưu)
  const draftEvents = useMemo(() => placed(), [placed, events]); // eslint-disable-line react-hooks/exhaustive-deps

  const firstRender = useRef(true);
  useEffect(() => {
    if (firstRender.current) { firstRender.current = false; return undefined; }
    const timer = setTimeout(() => {
      const api = calendarRef.current?.getApi();
      if (!api) return;
      api.batchRendering(() => (pendingRef.current || []).forEach((p) => {
        const ev = api.getEventById(p.id);
        if (!ev || !p.start || !p.end) return;
        if (ev.start?.getTime() !== new Date(p.start).getTime() || ev.end?.getTime() !== new Date(p.end).getTime()) ev.setDates(p.start, p.end);
        if (p.resourceId != null && String(ev.getResources()[0]?.id) !== String(p.resourceId)) ev.setResources([String(p.resourceId)]);
      }));
    }, 0);
    return () => clearTimeout(timer);
  }, [drafts, calendarRef]);

  /* ---------------- Huy hiệu / lọc ---------------- */
  // id ĐGSC → trạng thái ĐGTC của nó
  const byPrimary = useMemo(() => new Map((lots || []).map((l) => [String(l.primary_id), l])), [lots]);
  const draftPrimaryIds = useMemo(() => new Set(drafts.map((d) => String(d.block.lot.primary_id))), [drafts]);

  /** Thanh đang thực thi / chờ XN của phòng ĐGSC Offline (có id lô) */
  const isRunPrimary = useCallback((event) => {
    const p = event?.extendedProps || {};
    return !!p.is_running && Number(p.run_stage_code) === 7 && (p.plan_ids || []).length > 0
      && !onlineRoomSet?.has(String(event.getResources?.()[0]?.id ?? p.resourceId ?? ''));
  }, [onlineRoomSet]);

  /** Bấm thanh ĐGSC Offline đang thực thi / chờ XN: chọn / bỏ chọn cho Gợi ý ĐGTC. Trả về false nếu không phải thanh đó */
  const toggleRunning = useCallback((event) => {
    if (!authorization || !isRunPrimary(event)) return false;
    const key = String(event.id);
    setRunPicks((prev) => {
      const next = new Map(prev);
      if (next.has(key)) next.delete(key); else next.set(key, (event.extendedProps.plan_ids || []).map(Number));
      return next;
    });
    return true;
  }, [authorization, isRunPrimary]);

  const clearRunning = useCallback(() => setRunPicks((prev) => (prev.size ? new Map() : prev)), []);

  const classesFor = useCallback((event) => {
    if (event.display === 'background') return [];
    const p = event.extendedProps || {};
    if (p.is_sp_draft) return p.is_clearning ? [] : ['fc-sp-draft'];
    if (p.is_running) {
      if (!isRunPrimary(event)) return [];
      const cls = runPicks.has(String(event.id)) ? ['is-batch-selected'] : [];
      if (on && lots && (p.plan_ids || []).some((id) => byPrimary.get(String(id))?.state === 'need')) {
        cls.push((p.plan_ids || []).some((id) => draftPrimaryIds.has(String(id))) ? 'fc-sp-drafted' : 'fc-sp-need');
      }
      return cls;
    }
    if (!on || !lots || p.is_clearning || Number(p.stage_code) !== 7) return [];
    const lot = byPrimary.get(planId(event.id));
    if (lot?.state === 'no_quota') return ['fc-sp-noquota'];
    if (!lot || lot.state !== 'need') return [];
    return [draftPrimaryIds.has(String(lot.primary_id)) ? 'fc-sp-drafted' : 'fc-sp-need'];
  }, [on, lots, byPrimary, draftPrimaryIds, runPicks, isRunPrimary]);

  /** filtered: phòng sau bộ lọc của người dùng; all: trước bộ lọc. Bật: chỉ phòng ĐGSC Offline + khu liên kết, xếp cặp */
  const filterResources = useCallback((filtered, all) => {
    if (!on || !available || !filtered || !pairOrder.size) return filtered;
    return (all || filtered)
      .filter((r) => pairOrder.has(String(r.parentId ?? r.id)))
      .map((r) => {
        const po = pairOrder.get(String(r.parentId ?? r.id));
        return r.parentId ? { ...r, stage_name: po.group } : { ...r, order_by: po.order, stage_name: po.group };
      });
  }, [on, available, pairOrder]);

  const toggle = useCallback(() => setOn((v) => !v), []);

  const counts = useMemo(() => {
    if (!lots) return null;
    return {
      need: lots.filter((l) => l.state === 'need').length,
      pushed: lots.filter((l) => l.state === 'pushed' || l.state === 'early').length,
      noQuota: lots.filter((l) => l.state === 'no_quota' || l.room_no_quota).length, // thiếu định mức ĐGTC (15/12/2026)
      total: lots.length,
    };
  }, [lots]);

  /** Chọn hết lô ĐGSC (trên lịch) còn ĐGTC chưa xếp */
  const selectNeed = useCallback(() => {
    const api = calendarRef.current?.getApi();
    if (!api || !lots) return;
    const list = api.getEvents()
      .filter((ev) => String(ev.id).endsWith('-main') && Number(ev.extendedProps?.stage_code) === 7
        && byPrimary.get(planId(ev.id))?.state === 'need')
      .map((ev) => ({ id: ev.id, stage_code: ev.extendedProps.stage_code, plan_master_id: ev.extendedProps.plan_master_id }));
    onSelect?.(list);
    // ĐGSC đang thực thi / chờ XN (thanh is_running) còn ĐGTC chưa xếp (29/12/2026)
    const picks = new Map();
    api.getEvents().filter((ev) => isRunPrimary(ev)
      && ev.extendedProps.plan_ids.some((id) => byPrimary.get(String(id))?.state === 'need'))
      .forEach((ev) => picks.set(String(ev.id), ev.extendedProps.plan_ids.map(Number)));
    setRunPicks(picks);
  }, [calendarRef, lots, byPrimary, onSelect, isRunPrimary]);

  /* ---------------- Gợi ý ---------------- */
  const selectedDrafts = useMemo(() => {
    const sel = new Set((selectedEvents || []).map((s) => String(s.id).replace(/-cleaning$/, '-main')));
    return drafts.filter((d) => sel.has(`${d.base}-main`));
  }, [selectedEvents, drafts]);

  // id gửi lên: ĐGSC ở phòng Offline (7) / ĐGTC Offline (10) đang chọn trên lịch + lô của khối nháp đang chọn (server tự
  // đổi ĐGSC → ĐGTC). 15/12/2026: bỏ khối ĐGSC phòng Online / ĐGTC Online / ĐGTC không có ĐGSC (chọn nhầm khối ĐGTC
  // Online ở khu dùng chung SP2-KV15 → nút vẫn đếm 4 lô rồi báo "Không có lô ĐGTC nào để xếp").
  const offlineSelected = useCallback((s) => {
    const ev = calendarRef.current?.getApi()?.getEventById(s.id);
    if (!ev) return true; // không tra được trên lịch thì để server lọc và báo lý do
    if (Number(s.stage_code) === 10) return !!ev.extendedProps?.offline_sp;
    return !onlineRoomSet?.has(String(ev.getResources()[0]?.id ?? ''));
  }, [calendarRef, onlineRoomSet]);
  const selectionIds = useMemo(() => [...new Set([
    ...(selectedEvents || [])
      .filter((s) => !String(s.id).includes('-theory') && [7, 10].includes(Number(s.stage_code)) && offlineSelected(s))
      .map((s) => Number(planId(s.id))).filter(Boolean),
    ...selectedDrafts.map((d) => Number(d.block.lot.id)),
    ...[...runPicks.values()].flat(),
  ])], [selectedEvents, selectedDrafts, offlineSelected, runPicks]);

  const currentBlocks = useCallback((exclude = new Set()) => {
    const byId = new Map(placed().map((e) => [e.id, e]));
    return drafts.filter((d) => !exclude.has(d.base)).map((d) => {
      const main = byId.get(`${d.base}-main`);
      const clean = byId.get(`${d.base}-cleaning`);
      return { room_id: Number(main.resourceId), start: sqlTime(main.start), end: sqlTime(main.end), end_clearning: sqlTime(clean?.end ?? main.end) };
    });
  }, [drafts, placed]);

  const suggest = useCallback(async (explicitIds = null) => {
    if (!authorization) return;
    const ids = explicitIds?.length ? explicitIds : selectionIds;
    if (!ids.length) {
      Swal.fire({
        icon: 'info',
        title: 'Chọn lô cần xếp ĐGTC',
        html: 'Bấm chọn trên lịch các lô <b>ĐGSC</b> ở phòng Offline (huy hiệu 📦 cam khi bật <b>📦 ĐGTC Offline</b>), '
          + 'kể cả thanh <b>▶ đang thực thi</b> / <b>⏳ Chờ XN</b> '
          + '(hoặc bấm ☑ trong nút <b>Ghép cặp</b> để chọn hết), rồi bấm <b>Gợi ý ĐGTC</b>.',
      });
      return;
    }

    const redoIds = new Set(ids.map(String));
    const redo = new Set(drafts.filter((d) => redoIds.has(String(d.block.lot.id)) || redoIds.has(String(d.block.lot.primary_id))).map((d) => d.base));
    redo.forEach((b) => redoIds.add(b));
    const redoDrafts = drafts.filter((d) => redo.has(d.base));
    Swal.fire({ title: 'Đang tìm giờ trống khu ĐGTC...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    let res;
    try {
      // Nháp đang có (trừ khối gợi ý lại): server không có trong CSDL → gửi làm khối giữ chỗ; lô của nháp gợi ý lại là lô
      // chưa có lịch trong CSDL nên gửi id ĐGTC của nó
      const reqIds = [...new Set([...ids, ...redoDrafts.map((d) => Number(d.block.lot.id))])];
      res = parseJson((await axios.post('/Schedual/offline-sp/suggest', { ids: reqIds, reserved: currentBlocks(redo) })).data);
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Không gợi ý được ĐGTC', text: e.response?.data?.message || e.message });
      return;
    }
    // Lô đã có khối nháp khác (không gợi ý lại) thì bỏ qua để không trùng
    const keep = drafts.filter((d) => !redo.has(d.base));
    const keepLots = new Set(keep.map((d) => String(d.block.lot.id)));
    const blocks = (res.blocks || []).filter((b) => !keepLots.has(String(b.lot.id)));
    const extra = extraHtml(res);
    if (!blocks.length) {
      Swal.fire({ icon: (res.skipped || []).some((s) => s.quota) ? 'warning' : 'info', title: 'Không có lô ĐGTC nào để xếp', html: extra || '', width: 760 });
      return;
    }
    const roomsOf = new Map((lots || []).map((l) => [String(l.id), l.rooms || []]));
    const pairs = blocks.map((b) => draftPair({ ...b, rooms: roomsOf.get(String(b.lot.id)) || [] }));
    const dropIds = new Set(redoDrafts.flatMap((d) => d.events.map((e) => e.id)));
    setDrafts([...keep, ...pairs]);
    setPendingChanges((prev) => [...prev.filter((p) => !dropIds.has(String(p.id))), ...pairs.flatMap((d) => d.events.map((e) => ({
      id: e.id, start: e.start, end: e.end, resourceId: e.resourceId, title: e.title, submit: 0,
    })))]);
    onSelect?.([]);
    clearRunning();

    const first = blocks.map((b) => b.start).sort()[0];
    const view = calendarRef.current?.getApi()?.view;
    const inView = view && toDate(first) >= view.activeStart && toDate(first) < view.activeEnd;
    const campaign = blocks.filter((b) => b.first_in_campaign === 0).length;
    const { isConfirmed } = await Swal.fire({
      icon: 'success',
      title: `Đã ${redo.size ? 'gợi ý lại' : 'thêm'} ${blocks.length} khối ĐGTC nháp lên lịch`
        + (campaign ? ` (${campaign} lô nối chiến dịch)` : ''),
      html: `Khối nháp màu <span style="background:${DRAFT_COLOR};color:#fff;padding:0 6px;border-radius:3px">tím</span>, tên có dấu ✎, `
        + `sớm nhất lúc <b>${hm(first)}</b>. Kéo thả để chỉnh khu / giờ (chỉ khu liên kết, không trước khi ĐGSC xong), `
        + 'rồi bấm <b>💾</b> (Ctrl + S) để lưu; bấm ✕ ở <b>Thay đổi chưa lưu</b> để bỏ toàn bộ.' + extra,
      width: extra ? 760 : 560,
      confirmButtonText: inView ? 'Đã hiểu' : 'Xem khối nháp',
      showCancelButton: !inView,
      cancelButtonText: 'Ở lại khung này',
    });
    if (isConfirmed && !inView) onGoto?.(toDate(first));
  }, [authorization, selectionIds, drafts, currentBlocks, setPendingChanges, onSelect, calendarRef, onGoto, lots, clearRunning]);

  /* ---------------- Lưu ---------------- */
  const splitChanges = useCallback((changes) => ({
    draft: (changes || []).filter((c) => draftIds.has(String(c.id))),
    other: (changes || []).filter((c) => !draftIds.has(String(c.id))),
  }), [draftIds]);

  const saveDrafts = useCallback(async ({ startDate, endDate, theory }) => {
    const byId = new Map(placed().map((e) => [e.id, e]));
    const blocks = drafts.map((d) => {
      const main = byId.get(`${d.base}-main`);
      const clean = byId.get(`${d.base}-cleaning`);
      const mainEnd = toDate(main.end);
      let cs = toDate(clean.start);
      let ce = toDate(clean.end);
      // Vệ sinh bị bỏ lại khu cũ / nằm trước lúc ĐGTC xong → đặt ngay sau, giữ thời lượng
      if (String(clean.resourceId) !== String(main.resourceId) || cs < mainEnd) {
        const dur = ce - cs;
        cs = mainEnd;
        ce = new Date(mainEnd.getTime() + dur);
      }
      return {
        room_id: Number(main.resourceId),
        ids: [d.block.lot.id],
        start: sqlTime(main.start),
        end: sqlTime(main.end),
        start_clearning: sqlTime(cs),
        end_clearning: sqlTime(ce),
        clearning_type: d.block.clearning_type,
        first_in_campaign: d.block.first_in_campaign,
      };
    });
    const data = parseJson((await axios.put('/Schedual/offline-sp/apply', { blocks, startDate, endDate, theory })).data);
    setDrafts([]);
    return data;
  }, [drafts, placed]);

  const clearDrafts = useCallback(() => setDrafts([]), []);

  return {
    available, on, toggle, lots, counts, classesFor, filterResources, selectNeed,
    toggleRunning, clearRunning, runPickCount: runPicks.size, runPicks,
    authorization, selectionCount: selectionIds.length, suggest,
    draftEvents, draftCount: drafts.length, splitChanges, saveDrafts, clearDrafts,
  };
}

function extraHtml(res) {
  const notes = (res.notes || []).map((n) => `<li>${esc(n)}</li>`).join('');
  // Lô thiếu định mức ĐGTC (15/12/2026): lên đầu, chữ đỏ, luôn mở sẵn để không bị bỏ sót
  const list = [...(res.skipped || [])].sort((a, b) => Number(!!b.quota) - Number(!!a.quota));
  const quotaCount = list.filter((s) => s.quota).length;
  const skipped = list.map((s) => `<li${s.quota ? ' style="color:#dc2626"' : ''}><b>${esc(s.title)}</b>: ${esc(s.reason)}</li>`).join('');
  if (!notes && !skipped) return '';
  return `<div style="text-align:left;font-size:13px;margin-top:10px">
    ${notes ? `<ul style="color:#64748b;margin:0 0 6px 18px">${notes}</ul>` : ''}
    ${skipped ? `<details ${res.blocks?.length && !quotaCount ? '' : 'open'}><summary style="cursor:pointer;color:#b45309"><b>${list.length} lô không gợi ý</b>`
      + (quotaCount ? ` <span style="color:#dc2626">(${quotaCount} lô thiếu định mức ĐGTC - khai báo ở Định Mức › Sản Xuất, công đoạn Đóng Gói Thứ Cấp)</span>` : '')
      + `</summary><ul style="margin:6px 0 0 18px;max-height:25vh;overflow:auto">${skipped}</ul></details>` : ''}
  </div>`;
}

/** Cụm nút trên thanh trên cùng của Gantt (chỉ hiện khi phân xưởng có phòng ĐGSC Offline; CSS .tool-group trong Pages/calendar.css).
 *  14/12/2026: gọn hơn; Gợi ý chỉ hiện khi đã chọn lô (trước đây hiện mờ). */
export function OfflineSpBar({ sp }) {
  if (!sp.available) return null;
  const { on, counts } = sp;
  const n = sp.selectionCount;
  const canSuggest = sp.authorization && n > 0;

  return (
    <>
      <div className="tool-group tool-group--sp">
        <span className="tool-group__title"
          title="Sắp lịch ĐGTC Offline: 1. xem phòng ĐGSC Offline cạnh khu ĐGTC, 2. chọn lô ĐGSC có 📦 cam (hoặc ☑ trong nút Ghép cặp), 3. gợi ý, chỉnh tay rồi bấm 💾">
          📦 ĐGTC Offline
        </span>
        <div
          className={`tool-group__btn${on ? ' is-on' : ''}`}
          onClick={sp.toggle}
          title={on
            ? `Đang chỉ hiện phòng ĐGSC Offline và khu ĐGTC liên kết (xếp cặp)${counts ? `: ${counts.need} lô chưa xếp ĐGTC (📦 cam trên lô ĐGSC)` : ''}. Bấm để hiện lại toàn bộ.`
            : 'Chỉ hiện phòng ĐGSC Offline, mỗi phòng nằm ngay trên các khu ĐGTC liên kết'}
        >
          <i className={`pi ${on ? 'pi-eye' : 'pi-eye-slash'}`}></i>
          Ghép cặp
          {on && counts && <span className="tool-group__count">{counts.need}</span>}
          {on && counts?.need > 0 && sp.authorization && (
            <i className="pi pi-check-square tool-group__icon-btn" title="Chọn hết lô ĐGSC đang hiện còn ĐGTC chưa xếp"
              onClick={(e) => { e.stopPropagation(); sp.selectNeed(); }}></i>
          )}
          {/* Nút Danh sách đã bỏ (15/12/2026): cảnh báo chuyển sang đây */}
          {on && counts?.pushed > 0 && (
            <span className="tool-group__count tool-group__count--warn"
              title="ĐGTC bị tự đẩy lùi / bắt đầu trước ĐGSC (nhãn ⚠ Bị đẩy lùi trên lịch) - cần xem lại">⚠ {counts.pushed}</span>
          )}
          {on && counts?.noQuota > 0 && (
            <span className="tool-group__count tool-group__count--danger"
              title="Lô ĐGTC Offline thiếu định mức ĐGTC (📦 đỏ / nhãn ⛔ trên lịch) - khai báo ở Định Mức › Sản Xuất, công đoạn Đóng Gói Thứ Cấp">⛔ {counts.noQuota}</span>
          )}
        </div>
        {canSuggest && (
          <div className="tool-group__btn tool-group__btn--purple" onClick={() => sp.suggest()}
            title={'Xếp ĐGTC của các lô đang chọn vào khu liên kết trống sớm nhất sau khi ĐGSC xong (theo ca, tránh ngày nghỉ, '
              + 'lô cùng thành phẩm liền nhau ghép chiến dịch): hiện khối nháp trên lịch, chỉnh tay rồi bấm 💾. Chọn khối nháp rồi bấm = gợi ý lại.'}>
            <i className="pi pi-sparkles"></i>
            Gợi ý ĐGTC
            <span className="tool-group__count">{n}</span>
          </div>
        )}
      </div>
    </>
  );
}
