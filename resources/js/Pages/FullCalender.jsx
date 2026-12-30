import React, { useRef, useState, useEffect, useLayoutEffect, useCallback, useMemo } from 'react';

import '@fullcalendar/daygrid/index.js';
import '@fullcalendar/resource-timeline/index.js';
import ReactDOM from 'react-dom/client';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import resourceTimelinePlugin from '@fullcalendar/resource-timeline';
import interactionPlugin, { Draggable } from '@fullcalendar/interaction';
import { config as fcConfig } from '@fullcalendar/core/internal';
import { useHotkeys } from "react-hotkeys-hook";
import { Calendar } from 'primereact/calendar';
import { Stepper } from 'primereact/stepper';
import { StepperPanel } from 'primereact/stepperpanel';
import { createRoot } from 'react-dom/client';
import { OverlayPanel } from 'primereact/overlaypanel';
import { MultiSelect } from 'primereact/multiselect';
import { DataTable } from 'primereact/datatable';
import { Column } from 'primereact/column';
import { Dialog } from 'primereact/dialog';
import axios from "axios";
import 'moment/locale/vi';
import dayjs from 'dayjs';
import Selecto from "react-selecto";
import Swal from 'sweetalert2';

import './calendar.css';
import CalendarSearchBox from '../Components/CalendarSearchBox';
import EventFontSizeInput from '../Components/EventFontSizeInput';
import ModalSidebar from '../Components/ModalSidebar';
import ExecLockButton from '../Components/ExecLockButton';
import NoteModal from '../Components/NoteModal';
import { wipControlSectionHtml, initWipControl, collectWipControl, hasWipLimits, runWipControl } from '../Plugins/WipControl';
import { useLotLinks } from '../Plugins/LotLinks'; // LotLinks (thử nghiệm)
import { useRoomWip, isRoomWipRow, RoomWipToggle } from '../Plugins/RoomWip'; // RoomWip (thử nghiệm)
import { useWeighAssist, WeighAssistBar, followWeighCleaning, placeWeighCleaning, weighKindClass, WEIGH_KIND_LABELS } from '../Plugins/WeighAssist'; // WeighAssist: sắp lịch cân bán tự động
import { useOfflineSp, OfflineSpBar } from '../Plugins/OfflineSp'; // OfflineSp: sắp lịch ĐGTC Offline (14/12/2026)

//import History from '../Components/History';
//import { CheckAuthorization } from '../Components/CheckAuthorization';

// Timeline mặc định chỉ cho tối đa 1000 ô; khung 3 tháng slot 1h cần ~2200 ô (nếu vượt, FullCalendar bỏ qua slotDuration).
fcConfig.MAX_TIMELINE_SLOTS = 3000;


// Nhóm quyền sửa Gantt (so sánh cứng theo tên role chính userGroup)
const SCHEDULER_ROLES = ['Admin', 'Schedualer'];
// Sắp lịch trung tâm cân: chỉ sửa / Submit lịch công đoạn cân - khớp App\Support\WeighingScheduler
const WEIGH_SCHEDULER_ROLE = 'Weighing Scheduler';
const WEIGH_ONLY_MSG = 'Nhóm quyền Weighing Scheduler chỉ được sắp lịch công đoạn cân và Sự Kiện Khác ở phòng cân';
const isWeighStage = (code) => [1, 2].includes(Number(code));
// Sắp lịch ĐGTC Offline (14/12/2026): chỉ ĐGTC (10) sau phòng ĐGSC Offline + Sự Kiện Khác ở khu ĐGTC -
// khớp App\Support\OfflineSpScheduler. Lịch ĐGTC Offline mang extendedProps.offline_sp (SchedualController::getEvents),
// dòng chờ sắp mang packaging_mode = 'offline' (attachPackagingMode).
const SP_SCHEDULER_ROLE = 'Offline SP Scheduler';
const SP_ONLY_MSG = 'Nhóm quyền Offline SP Scheduler chỉ được sắp lịch ĐGTC Offline và Sự Kiện Khác ở khu ĐGTC';
const isSpRoomStage = (code) => Number(code) === 10;
// kinds = các phạm vi của người đăng nhập ['weigh'] | ['sp'] | ['weigh','sp'] (17/12/2026: nhiều role = hợp phạm vi)
const ownRoomStageOf = (kinds, code) => kinds.some(kind => (kind === 'sp' ? isSpRoomStage(code) : isWeighStage(code)));
// Phạm vi theo loại người sắp lịch giới hạn (kind = 'weigh' | 'sp'); isOfflineSp: lịch / dòng là ĐGTC Offline
const inScopeOf = (kinds, stageCode, roomStage, isOfflineSp = false) => kinds.some(kind => (kind === 'sp'
  ? (Number(stageCode) === 10 && isOfflineSp) || (Number(stageCode) === 9 && isSpRoomStage(roomStage))
  : isWeighStage(stageCode) || (Number(stageCode) === 9 && isWeighStage(roomStage))));
// Phạm vi người sắp lịch cân: công đoạn cân, hoặc Sự Kiện Khác (9) đang nằm ở phòng cân - khớp WeighingScheduler::covers
// (trong component: inWeighScope / eventInWeighScope / isOwnRoomStage / scopeMsg theo scopeKind đang đăng nhập)
// Mã định mức (quota.process_code) của lịch tại 1 phòng: "<BTP>_<TP>_<phòng>"; riêng Cân NL khác (stage 2) có thêm
// hậu tố "_2" vì dùng chung phòng cân với Cân NL (dữ liệu cũ thiếu hậu tố thì vẫn nhận).
// Công đoạn tách nhiều lần (08/12/2026: Cân NL 1, PC 3, THT 4 - App\Support\WeighSplit::STAGES): lần ≥ 2 có
// định mức riêng, hậu tố "_L<lần>" (quota.weigh_index).
const SPLIT_STAGES = [1, 3, 4];
const weighIndexOf = (stageCode, weighIndex) => (SPLIT_STAGES.includes(Number(stageCode)) ? Math.max(1, Number(weighIndex) || 1) : 1);
// In Bao Bì (11, 28/12/2026): công đoạn phụ của ĐGSC, chạy ở phòng ĐGSC gắn cờ "Phòng in BB", mã định mức hậu tố "_11"
const PRINT_STAGE = 11;
// Phòng in BB có cả lịch ĐGSC lẫn In Bao Bì → xét trùng giờ / hút / giãn lịch chung một nhóm
const roomStageGroup = (code) => (Number(code) === PRINT_STAGE ? 7 : Number(code));
const quotaCodesFor = (code, stageCode, weighIndex = 1) => {
  if (Number(stageCode) === 2) return [code + '_2', code];
  if (Number(stageCode) === PRINT_STAGE) return [code + '_11'];
  const idx = weighIndexOf(stageCode, weighIndex);
  const base = idx > 1 ? `${code}_L${idx}` : code;
  // Lần tách PC / THT đặt ở phòng của công đoạn kia (THT2 cán ép ở phòng PC S1, 11/12/2026): mã định mức thêm "_S<CĐ>"
  // (WeighSplit::crossRoomSuffix). Nơi gọi luôn lọc thêm stage_code nên thử cả 2 dạng không lẫn định mức.
  return [base, `${base}_S${Number(stageCode)}`];
};
// Công đoạn trước tách SONG SONG (Cân NL; PC / THT khai song song ở danh mục BTP, 10/12/2026): công đoạn sau chờ xong
// MỌI lần cùng nhóm → mốc = giờ kết thúc muộn nhất. Nhóm = các mã "<lô>_<CĐ>_<lần>" cùng nextcessor_code; nối tiếp
// (THT1 → THT2) mỗi lần nextcessor khác nhau nên không gom (khớp SchedualController::predecessorGroup, WeighSplit::siblingQuery).
const SPLIT_PART_RE = /^(\d+)_(\d+)_\d+$/;
const splitGroupKey = (code, nextCode) => {
  const m = String(code ?? '').match(SPLIT_PART_RE);
  return m && SPLIT_STAGES.includes(Number(m[2])) && nextCode ? `${m[1]}_${m[2]}>${nextCode}` : null;
};
const parallelPredecessorEnd = (preCode, eventsByCode) => {
  const own = eventsByCode[preCode];
  const key = splitGroupKey(preCode, own?.nextcessor_code);
  if (!key) return own?.end;
  return Object.keys(eventsByCode).filter(c => splitGroupKey(c, eventsByCode[c]?.nextcessor_code) === key)
    .map(c => eventsByCode[c]?.end).filter(Boolean)
    .reduce((max, e) => (!max || dayjs(e).isAfter(dayjs(max)) ? e : max), own?.end);
};
// Chỉ mục mã → nhóm song song của một danh sách lịch Gantt (tính 1 lần cho mỗi mảng)
const splitIndexCache = new WeakMap();
const splitGroupIndex = (events) => {
  if (!Array.isArray(events)) return new Map();
  let idx = splitIndexCache.get(events);
  if (!idx) {
    idx = new Map();
    events.forEach(e => {
      const p = e?.extendedProps ?? e;
      const key = splitGroupKey(p?.code, p?.nextcessor_code);
      if (key) idx.set(String(p.code), key);
    });
    splitIndexCache.set(events, idx);
  }
  return idx;
};
// Lịch mã `code` có phải công đoạn trước `predCode` của một lô không: trùng mã, hoặc là lần khác cùng nhóm song song
// (lô sau chỉ trỏ predecessor_code tới 1 lần nhưng chờ xong MỌI lần → dời PC1 cũng phải đẩy THT). `events`: danh sách lịch
const isPredecessorPart = (predCode, code, events) => {
  if (!predCode || !code) return false;
  if (String(predCode) === String(code)) return true;
  const idx = splitGroupIndex(events);
  const key = idx.get(String(predCode));
  return key !== undefined && key === idx.get(String(code));
};
// Mọi lịch (không tính dòng vệ sinh) là công đoạn trước `predCode` - một dòng, hoặc mọi lần của nhóm song song
const predecessorEvents = (predCode, events) =>
  predCode ? events.filter(e => isPredecessorPart(predCode, e.extendedProps?.code, events) && !String(e.id).endsWith('-cleaning')) : [];
// Định mức q có đúng lần cân của lịch ev không (công đoạn khác luôn lần 1)
const sameWeighIndex = (q, stageCode, weighIndex) => weighIndexOf(q?.stage_code, q?.weigh_index) === weighIndexOf(stageCode, weighIndex);

const calendarPlugins = [dayGridPlugin, resourceTimelinePlugin, interactionPlugin];

const calendarViews = {
  resourceTimelineDay: {
    slotDuration: '00:15:00',
    slotMinTime: '00:00:00',
    slotMaxTime: '24:00:00',
    buttonText: 'Ngày',
    titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
  },
  resourceTimelineWeek: {
    slotDuration: { days: 1 },
    slotMinTime: '00:00:00',
    slotMaxTime: '24:00:00',
    buttonText: 'Tuần',
    titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
  },
  resourceTimelineMonth: {
    slotDuration: { days: 1 },
    slotMinTime: '00:00:00',
    slotMaxTime: '24:00:00',
    buttonText: 'Tháng',
    titleFormat: { year: 'numeric', month: 'short' },
  },
  resourceTimelineQuarter: {
    slotDuration: { days: 1 },
    duration: { months: 3 },
    buttonText: 'Quý',
    titleFormat: { year: 'numeric', month: 'short' },
  },
  resourceTimelineMonth1d: { type: 'resourceTimelineMonth', slotDuration: { days: 1 } },
  resourceTimelineQuarter4h: { type: 'resourceTimelineQuarter', slotDuration: '04:00:00' },
  resourceTimelineQuarter1d: { type: 'resourceTimelineQuarter', slotDuration: { days: 1 } },
};

/* --------------------------------------------------------------------------
 * Highlight sự kiện đang chọn.
 * Dùng class + outline (xem .fc-event.is-batch-selected trong calendar.css)
 * thay cho việc gán trực tiếp el.style.border:
 *  - border làm thay đổi kích thước hộp -> trình duyệt phải reflow lại cả
 *    timeline mỗi lần click / mỗi lần chuột di chuyển khi quét chọn.
 *  - outline chỉ repaint -> nhanh hơn rất nhiều.
 * Ngoài ra không còn ghi đè viền cam của các thay đổi chưa lưu (pendingChanges).
 * ------------------------------------------------------------------------ */
// Công đoạn có sắp khuôn chống trùng: 5 Định Hình (phòng ĐH có loại máy), 7 Đóng gói (khuôn ép vỉ)
const MOLD_STAGES = [5, 7];

const SELECTED_CLASS = 'is-batch-selected';

// Các màu chặn submit và ý nghĩa của chúng. Một lô có thể mang nhiều màu cùng lúc:
// màu nền chính là vi phạm được chấm sau cùng, các vi phạm còn lại nằm ở violation_colors.
// Giữ đồng bộ với $errorColors trong ValidateSubmitLogic.php và bảng chú thích ở NoteModal.
const SEQUENCE_COLOR = '#4d4b4bff';
const ERROR_REASONS = {
  '#920000ff': 'Cảnh Báo Ngày Đáp Ứng NL/BB',
  '#e54a4aff': 'Không Đáp Ứng Ngày Cần Hàng Theo Kế Hoạch',
  [SEQUENCE_COLOR]: 'Sai Trình Tự Công Đoạn',
};

// Các màu chỉ mang tính cảnh báo, không chặn submit
const WARNING_REASONS = {
  '#0f766eff': 'Thiếu Lịch Công Đoạn Liền Trước',
  '#ffd500ff': 'Lỗi Khuôn (Thiếu / Sai / Trùng)',
  '#e67e22': 'Sai Thiết Bị Nguồn NL',
  '#bda124ff': 'Quá Hạn Biệt Trữ',
  '#e4e405e2': 'Lô Thẩm Định Vệ Sinh',
};

// Hằng số ngoài component: tránh tạo mảng/đối tượng mới mỗi lần render
const SELECTO_TARGETS = ['.fc-event:not(.fc-bg-event):not(.fc-ngay-nghi)'];
const SELECTO_TOGGLE_KEYS = ['shift'];

const markEventSelected = (el) => {
  if (el) el.classList.add(SELECTED_CLASS);
};

const unmarkEventSelected = (el) => {
  if (el) el.classList.remove(SELECTED_CLASS);
};

const clearAllEventSelection = () => {
  document
    .querySelectorAll(`.fc-event.${SELECTED_CLASS}`)
    .forEach((el) => el.classList.remove(SELECTED_CLASS));
};

/* --------------------------------------------------------------------------
 * Bọc FullCalendar trong React.memo.
 *
 * FullCalendar (@fullcalendar/react v6) KHÔNG có shouldComponentUpdate: mỗi lần
 * component cha render lại, componentDidUpdate của nó gọi calendar.resetOptions()
 * với toàn bộ props -> FullCalendar tính lại options và render lại TOÀN BỘ
 * timeline (chạy lại eventContent / eventClassNames cho từng sự kiện).
 * Vì vậy chỉ cần setState nhỏ như "chọn 1 sự kiện" cũng làm cả lịch vẽ lại,
 * gây giật/chậm khi click chọn hoặc quét chọn.
 *
 * MemoFullCalendar chỉ render lại khi một trong các giá trị ở prop `__deps`
 * thay đổi (đó là các state thực sự ảnh hưởng tới hình ảnh của lịch).
 * Các handler chạy SAU render phải lấy qua ref (fcLatest) để không bị closure cũ.
 * ------------------------------------------------------------------------ */
const areCalendarPropsEqual = (prev, next) => {
  const a = prev.__deps || [];
  const b = next.__deps || [];
  if (a.length !== b.length) return false;
  for (let i = 0; i < a.length; i += 1) {
    if (!Object.is(a[i], b[i])) return false;
  }
  return true;
};

const MemoFullCalendar = React.memo(
  React.forwardRef(function MemoFullCalendarInner({ __deps, ...rest }, ref) {
    return <FullCalendar ref={ref} {...rest} />;
  }),
  areCalendarPropsEqual
);

const ScheduleTest = () => {

  const calendarRef = useRef(null);
  // Giữ tham chiếu tới bản mới nhất của các handler dùng trong FullCalendar.
  // Nhờ vậy lịch không cần render lại mà handler vẫn đọc được state mới nhất.
  const fcLatest = useRef({});
  const previewTargetRef = useRef(null); // Lưu sự kiện mục tiêu của Xem trước chuỗi
  const selectoRef = useRef(null);
  moment.locale('vi');
  const [showSidebar, setShowSidebar] = useState(false);
  const [viewConfig, setViewConfig] = useState({ timeView: 'resourceTimelineWeek', slotDuration: '00:15:00', is_clearning: true });
  const [pendingChanges, setPendingChanges] = useState([]);
  const [undoStack, setUndoStack] = useState([]);
  const currentSnapshotRef = useRef(null);
  const [saving, setSaving] = useState(false);
  const [selectedEvents, setSelectedEvents] = useState([]);
  const [percentShow, setPercentShow] = useState("100%");
  const searchResultsRef = useRef([]);
  const currentIndexRef = useRef(-1);
  const lastQueryRef = useRef("");
  const slotViewWeeks = ['resourceTimelineWeek1day', 'resourceTimelineWeek4h', 'resourceTimelineWeek1h', 'resourceTimelineWeek15'];
  const slotViewMonths = ['resourceTimelineMonth1d', 'resourceTimelineMonth4h', 'resourceTimelineMonth1h',];
  const slotViewQuarters = ['resourceTimelineQuarter1d', 'resourceTimelineQuarter4h', 'resourceTimelineQuarter1h'];
  const slotViewCustoms = ['resourceTimelineCustom', 'resourceTimelineCustom4h', 'resourceTimelineCustom1h'];
  const [slotIndex, setSlotIndex] = useState(0);
  const [isFullscreen, setIsFullscreen] = useState(false); // ẩn topNAV/leftNAV để xem chart rộng
  const [eventFontSize, setEventFontSize] = useState(22); // default 14px
  const [selectedRows, setSelectedRows] = useState([]);
  const [showNoteModal, setShowNoteModal] = useState(false);
  const [viewName, setViewName] = useState("resourceTimelineWeek");
  const [showRenderBadge, setShowRenderBadge] = useState(false);
  const [workingSunday, setWorkingSunday] = useState(false);
  const [offDays, setOffDays] = useState([]);
  // Ngày Làm Việc Ngoại Lệ (off_days_exception, 15/12/2026): ngày nghỉ công ty mà phân xưởng đang xem đi làm
  const [offDayExceptions, setOffDayExceptions] = useState([]); // [{date, note, created_by}]
  const [companyOffDays, setCompanyOffDays] = useState([]);     // lịch nghỉ chung của công ty (chưa trừ ngoại lệ)
  const [canEditOffDayException, setCanEditOffDayException] = useState(false);
  const [multiStage, setMultiStage] = useState(false);

  const [events, setEvents] = useState([]);
  const [moldWarningIndex, setMoldWarningIndex] = useState(-1);
  const moldWarningEvents = useMemo(() => events.filter(e => e.mold_warning), [events]);
  // Lịch bị xếp sai thiết bị theo ma trận "Cảnh Báo Nguồn NL"
  const sourceWarningEvents = useMemo(() => events.filter(e => e.source_warning), [events]);

  // Lịch trùng giờ: chỉ xét lô chưa hoàn thành (finished = 0), cùng phòng (resourceId)
  // và cùng công đoạn (stage_code), tính cả vệ sinh, bỏ qua Cân NL (stage_code 1, 2)
  // và sự kiện BT - HC - TI (stage_code 8).
  // Vị trí lấy theo pendingChanges nếu có để thấy ngay khi vừa kéo thả, chưa cần lưu.
  const [overlapIndex, setOverlapIndex] = useState(-1);
  const [showOverlapMarks, setShowOverlapMarks] = useState(true);
  const overlapInfo = useMemo(() => {
    const pendingById = new Map((pendingChanges || []).map(p => [String(p.id), p]));
    const groups = new Map();
    events.forEach(e => {
      if (Number(e.finished) !== 0) return;
      const stage = Number(e.stage_code);
      if (stage === 1 || stage === 2 || stage === 8) return;
      const p = pendingById.get(String(e.id));
      const resourceId = p?.resourceId ?? e.resourceId;
      const start = new Date(p?.start ?? e.start).getTime();
      const end = new Date(p?.end ?? e.end).getTime();
      if (!resourceId || !(end > start)) return;
      const key = `${resourceId}|${roomStageGroup(stage)}`;
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push({ id: String(e.id), planId: String(e.plan_id), resourceId, start, end });
    });

    const ids = new Set();
    const spots = []; // mỗi cặp trùng: event đến sau + thời điểm bắt đầu chồng
    groups.forEach(list => {
      list.sort((a, b) => a.start - b.start);
      let active = [];
      list.forEach(cur => {
        active = active.filter(a => a.end > cur.start);
        let hit = false;
        active.forEach(a => {
          if (a.planId === cur.planId) return; // sản xuất & vệ sinh của cùng một lô
          ids.add(a.id);
          hit = true;
        });
        if (hit) {
          ids.add(cur.id);
          spots.push({ id: cur.id, resourceId: cur.resourceId, start: cur.start });
        }
        active.push(cur);
      });
    });
    spots.sort((a, b) => String(a.resourceId).localeCompare(String(b.resourceId)) || a.start - b.start);
    return { ids, spots };
  }, [events, pendingChanges]);
  const overlapIds = showOverlapMarks ? overlapInfo.ids : null;

  const [resources, setResources] = useState([]);

  const [selectedStagesFilter, setSelectedStagesFilter] = useState(null);
  const stageFilterOptions = useMemo(() => {
    const uniqueStages = [...new Set((resources || []).map(r => r.stage_name).filter(Boolean))];
    return uniqueStages.map(s => ({ label: s, value: s }));
  }, [resources]);

  const [selectedRoomsFilter, setSelectedRoomsFilter] = useState(null);
  const roomFilterOptions = useMemo(() => {
    let filteredResources = resources || [];
    if (selectedStagesFilter && selectedStagesFilter.length > 0) {
      filteredResources = filteredResources.filter(r => selectedStagesFilter.includes(r.stage_name));
    }
    const uniqueRooms = [...new Set(filteredResources.map(r => r.title).filter(Boolean))];
    return uniqueRooms.map(s => ({ label: s, value: s }));
  }, [resources, selectedStagesFilter]);
  const [personnelEvents, setPersonnelEvents] = useState([]);
  // Phòng đang bận theo trang Thực Thi Sản Xuất (Nhận phòng → hiện tại), chỉ để xem
  const [runningEvents, setRunningEvents] = useState([]);

  // Server tự bật Khóa TTSX khi người sắp lịch quên khóa mà sửa lịch thủ công (middleware AutoLockExecution, PXV1):
  // chỉ báo nút "Khóa TTSX" trên Gantt (ExecLockButton) chuyển sang "Đang khóa TTSX" (sự kiện execLockChanged), không hiện hộp thông báo.
  const remindExecAutoLock = useCallback((data) => {
    window.dispatchEvent(new CustomEvent('execLockChanged', { detail: data }));
  }, []);

  // Thao tác lưu thẳng (thêm lịch, gỡ lịch...): server khóa sau khi lưu, báo qua header X-Exec-Auto-Locked
  useEffect(() => {
    const id = axios.interceptors.response.use(res => {
      if (res.headers?.['x-exec-auto-locked']) {
        axios.get('/Schedual/executionLock').then(({ data }) => remindExecAutoLock(data)).catch(() => { });
      }
      return res;
    });
    return () => axios.interceptors.response.eject(id);
  }, [remindExecAutoLock]);

  // Kéo thả chưa lưu: khóa ngay khi giao diện có thay đổi (không đợi bấm lưu). Mỗi thay đổi mới, và mỗi 3 phút khi còn
  // thay đổi chưa lưu trên màn hình, gia hạn thời gian chờ không hoạt động của khóa (server tự mở sau 10 phút không thao tác).
  const pendingCount = pendingChanges.length;
  useEffect(() => {
    if (!pendingCount) return;
    const ping = () => axios.put('/Schedual/executionLock/auto', { source: 'kéo thả chưa lưu' })
      .then(({ data }) => data.just_locked && remindExecAutoLock(data))
      .catch(() => { });
    ping();
    const timer = setInterval(ping, 3 * 60000);
    return () => clearInterval(timer);
  }, [pendingCount, remindExecAutoLock]);
  const [showPersonnel, setShowPersonnel] = useState(false);
  const [historyData, setHistoryData] = useState([]);
  const hoverTimeoutRef = useRef(null);
  const [loadingHistory, setLoadingHistory] = useState(false);
  const [showHistoryHover, setShowHistoryHover] = useState(false);
  const [showHistoryDialog, setShowHistoryDialog] = useState(false);

  const [showDetailHover, setShowDetailHover] = useState(false);
  const [hoverDetailData, setHoverDetailData] = useState(null);
  const detailHoverTimeoutRef = useRef(null);
  const [sumBatchByStage, setSumBatchByStage] = useState([]);
  const [plan, setPlan] = useState([]);
  const [quota, setQuota] = useState([]);
  const [roomLinks, setRoomLinks] = useState([]);
  // Phòng ĐGSC chạy Online: ĐGTC (10) song song với ĐGSC (7) - SchedualController::view / PackagingFlow
  const [packagingOnlineRooms, setPackagingOnlineRooms] = useState([]);
  const onlineRoomSet = useMemo(() => new Set((packagingOnlineRooms || []).map(String)), [packagingOnlineRooms]);
  // ĐGSC Online → ĐGTC: ĐGTC được bắt đầu cùng ĐGSC (mốc = giờ BẮT ĐẦU ĐGSC thay vì giờ kết thúc)
  const isOnlinePackEvents = (predEv, succEv) =>
    Number(succEv?.extendedProps?.stage_code) === 10 && Number(predEv?.extendedProps?.stage_code) === 7 &&
    onlineRoomSet.has(String(predEv?.getResources?.()[0]?.id ?? predEv?.extendedProps?.resourceId));
  // Kéo thả / kéo dãn ĐGSC (7) ở phòng Online - kể cả lô bị dời theo (giãn lan truyền, Cascade) → ĐGTC (10) cùng lô
  // dời CÙNG GIỜ ngay trên Gantt (user 12/12/2026). Khớp SchedualController::syncOnlineSecondary: ĐGTC có code =
  // nextcessor_code của ĐGSC và cùng plan_master (lô con chia thị trường dùng chung mã); khu = khu liên kết với phòng
  // ĐGSC (khu đang ở, rồi khu có định mức; lấy khu còn trống, hết thì khu đầu); vệ sinh theo định mức khu (VS-II → C2,
  // khác → C1; không có định mức thì dài như vệ sinh ĐGSC). Thay đổi trả về mang cờ follow_primary: chỉ để xem / hoàn
  // tác trên Gantt, KHÔNG gửi lên server - lúc lưu, server tự đặt lại ĐGTC theo ĐGSC (handleSaveChanges lọc bỏ).
  const followOnlineSecondary = (api, updates) => {
    if (!api || !updates?.length || onlineRoomSet.size === 0) return [];
    const byId = new Map(updates.map(u => [String(u.id), u]));
    const all = api.getEvents();
    const baseOf = (id) => String(id).replace(/-(main|cleaning)$/, '');
    const roomOf = (ev) => String(byId.get(String(ev.id))?.resourceId ?? ev.getResources?.()[0]?.id ?? '');

    // Cặp ĐGSC Online (giờ mới) → ĐGTC, theo giờ bắt đầu mới (lô đầu chiến dịch chọn khu trước)
    const pairs = [];
    const seen = new Set();
    updates
      .filter(u => String(u.id).endsWith('-main'))
      .map(u => ({ u, ev: api.getEventById(u.id) }))
      .filter(({ ev }) => ev && Number(ev.extendedProps?.stage_code) === 7 && Number(ev.extendedProps?.finished) !== 1
        && ev.extendedProps?.nextcessor_code && onlineRoomSet.has(roomOf(ev)))
      .sort((a, b) => new Date(a.u.start) - new Date(b.u.start))
      .forEach(({ u, ev }) => {
        const p = ev.extendedProps;
        const sec = all.find(e => String(e.id).endsWith('-main') && Number(e.extendedProps?.stage_code) === 10
          && String(e.extendedProps?.code) === String(p.nextcessor_code)
          && String(e.extendedProps?.plan_master_id) === String(p.plan_master_id)
          && Number(e.extendedProps?.finished) !== 1 && !e.extendedProps?.is_running);
        if (!sec || seen.has(String(sec.id))) return;
        seen.add(String(sec.id));
        pairs.push({ u, ev, sec });
      });
    if (!pairs.length) return [];

    // ĐGTC trong lượt này: giờ trên lịch là giờ cũ, không tính khu bận (đã đặt thì xét theo `placed`)
    const pairBases = new Set(pairs.map(x => baseOf(x.sec.id)));
    const placed = [];
    const out = [];
    pairs.forEach(({ u, ev, sec }) => {
      const sp = sec.extendedProps;
      const priRoom = roomOf(ev);
      const curRoom = String(sec.getResources()[0]?.id ?? '');
      const start = new Date(u.start);
      const end = new Date(u.end);

      const priCleanId = `${baseOf(ev.id)}-cleaning`;
      const priCleanU = byId.get(priCleanId);
      const priCleanEv = api.getEventById(priCleanId);
      const priCleanMs = priCleanU ? Math.max(0, new Date(priCleanU.end) - new Date(priCleanU.start))
        : (priCleanEv?.start && priCleanEv?.end ? priCleanEv.end - priCleanEv.start : 0);
      const base = String(sp.process_code ?? '').split('_').slice(0, 2).join('_');
      const quotaOf = (roomId) => (base ? quota.find(q => Number(q.stage_code) === 10
        && quotaCodesFor(`${base}_${roomId}`, 10).includes(q.process_code)) : null);
      const cleanType = ev.extendedProps?.title_clearning || 'VS-II';
      const cleanMs = (roomId) => {
        const q = quotaOf(roomId);
        return q ? timeToMilliseconds(cleanType === 'VS-II' ? q.C2_time : q.C1_time) : priCleanMs;
      };

      let linked = [...new Set(roomLinks.filter(l => String(l.source_room_id) === priRoom)
        .map(l => String(l.target_room_id)))].filter(id => api.getResourceById(id));
      if (!linked.length) linked = curRoom ? [curRoom] : [];
      if (!linked.length) return;
      linked.sort((a, b) => ((a !== curRoom) - (b !== curRoom)) || (!quotaOf(a) - !quotaOf(b)));

      const busy = (roomId, a, b) => placed.some(x => x.room === roomId && x.a < b && x.b > a)
        || all.some(e => Number(e.extendedProps?.stage_code) === 10 && !pairBases.has(baseOf(e.id))
          && e.display !== 'background' && !e.extendedProps?.is_personnel && !String(e.id).endsWith('-theory')
          && String(e.getResources()[0]?.id) === roomId && e.start && e.start < b && (e.end || e.start) > a);
      const roomId = linked.find(r => !busy(r, start, new Date(end.getTime() + cleanMs(r)))) ?? linked[0];
      const cleanEnd = new Date(end.getTime() + cleanMs(roomId));
      placed.push({ room: roomId, a: start, b: cleanEnd });

      out.push({ id: sec.id, start: start.toISOString(), end: end.toISOString(), resourceId: roomId, title: sec.title, submit: sp.submit, follow_primary: true });
      const secClean = api.getEventById(`${baseOf(sec.id)}-cleaning`);
      if (secClean) {
        out.push({ id: secClean.id, start: end.toISOString(), end: cleanEnd.toISOString(), resourceId: roomId, title: secClean.title, submit: secClean.extendedProps?.submit, follow_primary: true });
      }
    });
    return out;
  };
  // Gộp ĐGTC đi theo vào danh sách thay đổi và đặt ngay lên lịch (placeWeighCleaning chỉ đặt giờ + phòng, dùng chung được)
  const withSecondaryFollow = (api, updates) => {
    const follow = followOnlineSecondary(api, updates);
    if (!follow.length) return updates;
    placeWeighCleaning(api, follow);
    const ids = new Set(follow.map(f => String(f.id)));
    return [...updates.filter(u => !ids.has(String(u.id))), ...follow];
  };
  const [blisterMolds, setBlisterMolds] = useState([]);
  const [finishedProductMolds, setFinishedProductMolds] = useState([]);
  // Định mức khuôn ĐH (CĐ 5) theo BTP, server đã trải ra từng product_caterogy_id
  const [intermediateProductMolds, setIntermediateProductMolds] = useState([]);
  const [stageMap, setStageMap] = useState({});
  const [contextMenuInfo, setContextMenuInfo] = useState({ visible: false, x: 0, y: 0, event: null });
  const [type, setType] = useState(true);
  const [isCleaningHidden, setIsCleaningHidden] = useState(() => {
    return JSON.parse(sessionStorage.getItem('cleaningHidden')) || false;
  });
  const [loading, setLoading] = useState(false);
  const [authorization, setAuthorization] = useState(false);
  // Nhóm quyền chính "Weighing Scheduler" (sắp lịch trung tâm cân): chỉ sửa / xoá / Submit lịch công đoạn cân (1, 2)
  // và Sự Kiện Khác (9) ở phòng cân.
  // Server chặn lại lần nữa (RestrictWeighingScheduler + WeighingScheduler).
  const [weighOnly, setWeighOnly] = useState(false);
  // 14/12/2026: weighOnly = người sắp lịch GIỚI HẠN PHẠM VI (Weighing Scheduler hoặc Offline SP Scheduler);
  // scopeKind cho biết loại: 'weigh' | 'sp' | null. Server chặn lại (RestrictWeighingScheduler + ScopedScheduler).
  // 17/12/2026: user mang nhiều role → scopeKinds = mọi phạm vi (server: ScopedScheduler::kinds); scopeKind = 'both' khi có cả 2
  const [scopeKinds, setScopeKinds] = useState([]);
  const scopeKind = scopeKinds.length > 1 ? 'both' : (scopeKinds[0] ?? null);
  const hasSpScope = scopeKinds.includes('sp');
  const hasWeighScope = scopeKinds.includes('weigh');
  const scopeMsg = scopeKind === 'both' ? `${WEIGH_ONLY_MSG}; ${SP_ONLY_MSG}` : scopeKind === 'sp' ? SP_ONLY_MSG : WEIGH_ONLY_MSG;
  const isOwnRoomStage = (code) => ownRoomStageOf(scopeKinds, code);
  const inWeighScope = (stageCode, roomStage, isOfflineSp = false) => inScopeOf(scopeKinds, stageCode, roomStage, isOfflineSp);
  const eventInWeighScope = (ev, resource = ev?.getResources?.()[0]) =>
    inWeighScope(ev?.extendedProps?.stage_code, resource?.extendedProps?.stage_code, !!ev?.extendedProps?.offline_sp);
  // Nhãn cảnh báo trên thanh lọc (Sự Kiện Đen, Lịch chưa submit, Tồn BTP, Lịch trùng khuôn, Chỗ trùng giờ):
  // chỉ hiện cho role chính Admin / Schedualer (yêu cầu user 25/11/2026)
  const [showWarnBadges, setShowWarnBadges] = useState(false);
  const [heightResource, setHeightResource] = useState("1px");
  const [reasons, setReasons] = useState([]);
  const [bkcCode, setBkcCode] = useState([]);
  const [lines, setLines] = useState(['S16']);
  const [allLines, setAllLines] = useState([]);
  const [userID, setUserID] = useState(null);
  // Tịnh tuyến theo xác nhận hoàn thành (thử nghiệm): chỉ user được phép mới xem được lịch sử tịnh tuyến
  const [canReroute, setCanReroute] = useState(false);
  const [production, setProduction] = useState(null);
  const [isCascadeMode, setIsCascadeMode] = useState(() => {
    return JSON.parse(sessionStorage.getItem('cascadeMode')) || false;
  });
  const [blackViolationCount, setBlackViolationCount] = useState(0);


  const [activePlanMasterIds, setActivePlanMasterIds] = useState([]); // Mảng để chứa nhiều mã lọc cùng lúc
  const stageName = {
    1: 'Cân Nguyên Liệu',
    3: 'Pha Chế',
    4: 'Trộn Hoàn Tất',
    5: 'Định Hình',
    6: 'Bao Phim',
    7: 'ĐGSC-ĐGTC',
    11: 'In Bao Bì'
  };

  // ĐGSC phòng Online: server xếp ĐGTC cùng giờ, báo khu ĐGTC trùng giờ / chưa liên kết (10/12/2026)
  // printList: In Bao Bì chưa xếp / chưa dời theo ĐGSC được (28/12/2026)
  function showSecondaryWarnings(list, printList) {
    const items = (list || []).filter(Boolean);
    const prints = (printList || []).filter(Boolean);
    if (!items.length && !prints.length) return false;
    const ul = (rows) => `<ul>${rows.map(w => `<li>${String(w).replace(/</g, '&lt;')}</li>`).join('')}</ul>`;
    Swal.fire({
      icon: 'warning',
      title: items.length ? (prints.length ? 'ĐGTC Online và In Bao Bì' : 'ĐGTC Online') : 'In Bao Bì chưa xếp theo ĐGSC được',
      html: `<div style="text-align:left">${items.length ? ul(items) : ''}${prints.length ? `${items.length ? '<b>In Bao Bì:</b>' : ''}${ul(prints)}` : ''}</div>`,
      width: 720,
    });
    return true;
  }

  function toLocalISOString(date) {
    const pad = (n) => String(n).padStart(2, '0');

    return (
      date.getFullYear() + '-' +
      pad(date.getMonth() + 1) + '-' +
      pad(date.getDate()) + 'T' +
      pad(date.getHours()) + ':' +
      pad(date.getMinutes()) + ':' +
      pad(date.getSeconds()) + '.000Z'
    );
  }

  // Get dữ liệu ban đầu

  useEffect(() => {
    const handleClick = () => {
      if (contextMenuInfo.visible) {
        setContextMenuInfo({ ...contextMenuInfo, visible: false });
      }
    };
    window.addEventListener('click', handleClick);
    return () => window.removeEventListener('click', handleClick);
  }, [contextMenuInfo]);

  useEffect(() => {

    Swal.fire({
      title: "Đang tải dữ liệu...",
      html: `
        <div style="margin-top: 10px; font-size: 14px; color: #555;">Đang lấy dữ liệu từ máy chủ...</div>
        <div style="width: 100%; background-color: #e9ecef; border-radius: 4px; margin-top: 15px; overflow: hidden; height: 12px;">
          <div id="swal-progress-bar" style="width: 0%; height: 100%; background-color: #3b82f6; transition: width 0.2s ease;"></div>
        </div>
        <div id="swal-progress-text" style="margin-top: 5px; font-size: 12px; font-weight: bold; color: #3b82f6;">0%</div>
      `,
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
        const progressBar = document.getElementById('swal-progress-bar');
        const progressText = document.getElementById('swal-progress-text');
        let currentProgress = 0;

        window.calendarFakeProgress = setInterval(() => {
          if (currentProgress < 90) {
            const increment = Math.max(1, Math.floor((90 - currentProgress) / 5));
            currentProgress += increment;
            if (progressBar) progressBar.style.width = currentProgress + '%';
            if (progressText) progressText.textContent = currentProgress + '%';
          }
        }, 150);
      },
      willClose: () => {
        if (window.calendarFakeProgress) clearInterval(window.calendarFakeProgress);
      }
    });

    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;
    axios.post("/Schedual/view", {
      startDate: toLocalISOString(activeStart),
      endDate: toLocalISOString(activeEnd),
      viewtype: viewName,
    })
      .then(res => {

        let data = res.data;

        if (typeof data === "string") {
          data = data.replace(/^<!--.*?-->/, "").trim();
          //data = JSON.parse(data);
        }


        setAuthorization([...SCHEDULER_ROLES, WEIGH_SCHEDULER_ROLE, SP_SCHEDULER_ROLE].includes(data.authorization) && data.production == data.department)

        // Admin và BOD sắp/sửa lịch được ở mọi phân xưởng (đổi PX bằng menu chọn phân xưởng)
        if (data.authorization === 'Admin' || data.department == 'BOD') {
          setAuthorization(true);
        }

        // Weighing Scheduler / Offline SP Scheduler: cùng các giới hạn (weighOnly), khác phạm vi (scopeKind)
        // 17/12/2026: server gửi scope_kinds theo MỌI role được gán (có Admin / Schedualer thì [])
        const kinds = Array.isArray(data.scope_kinds) ? data.scope_kinds
          : (data.authorization === WEIGH_SCHEDULER_ROLE ? ['weigh'] : data.authorization === SP_SCHEDULER_ROLE ? ['sp'] : []);
        const isWeighScheduler = kinds.length > 0;
        setWeighOnly(isWeighScheduler);
        setScopeKinds(kinds);
        setShowWarnBadges(SCHEDULER_ROLES.includes(data.authorization));
        // Tịnh tiến (cascade) sẽ dời cả công đoạn sau nên tắt hẳn với người sắp lịch cân
        if (isWeighScheduler) {
          setIsCascadeMode(false);
          sessionStorage.setItem('cascadeMode', 'false');
        }

        setEvents(data.events);
        setResources(data.resources);
        if (data.personnel_events) {
          setPersonnelEvents(data.personnel_events);
        }
        setRunningEvents(data.running_events || []);
        setType(data.type)
        setStageMap(data.stageMap);
        setSumBatchByStage(data.sumBatchByStage);
        setReasons(data.reason)
        setLines(data.Lines)
        setAllLines(data.allLines)
        sessionStorage.setItem('theoryHidden', 0);

        if (!authorization) {
          setPlan(data.plan);
          setQuota(data.quota);
          setRoomLinks(data.room_links ?? []);
          setPackagingOnlineRooms(data.packaging_online_rooms ?? []);
          setBlisterMolds(data.blister_molds ?? []);
          setFinishedProductMolds(data.finished_product_molds ?? []);
          setIntermediateProductMolds(data.intermediate_product_molds ?? []);
          setOffDays(data.off_days);
          setOffDayExceptions(data.off_day_exceptions ?? []);
          setCompanyOffDays((data.company_off_days ?? []).map(d => String(d).slice(0, 10)));
          setCanEditOffDayException(!!data.can_edit_off_day_exception);
          setBkcCode(data.bkc_code);
          setUserID(data.UesrID);
          setCanReroute(!!data.can_reroute);
          setProduction(data.production);

        }

        switch (data.production) {
          case "PXV1":
            setHeightResource('1px');
            break;
          case "PXV2":
            setHeightResource('50px');
            break;
          case "PXVH":
            setHeightResource('50px');
            break;
          case "PXTN":
            setHeightResource('50px');
            break;
          case "PXDN":
            setHeightResource('60px');
            break;
        }

        setTimeout(() => {
          Swal.close();

        }, 100);


      })
      .catch(err => {
        // console.error("API error:", err)
      });

  }, [loading]);

  useHotkeys("alt+q", (e) => {
    e.preventDefault();

    handleViewChange("resourceTimelineDay");
  },
    { enableOnFormTags: false }
  );

  useHotkeys("alt+w", (e) => {
    e.preventDefault();

    handleViewChange("resourceTimelineWeek");
  },
    { enableOnFormTags: false }
  );

  useHotkeys("alt+e", (e) => {
    e.preventDefault();

    handleViewChange("resourceTimelineMonth");
  },
    { enableOnFormTags: false }
  );

  useHotkeys("alt+r", (e) => {
    e.preventDefault();

    handleViewChange("resourceTimelineQuarter");
  },
    { enableOnFormTags: false }
  );

  useHotkeys("ctrl+s", (e) => {
    e.preventDefault();

    handleSaveChanges();
  },
    { enableOnFormTags: false }
  );

  useHotkeys("alt+f", (e) => {
    e.preventDefault();

    setIsFullscreen(v => !v);
  },
    { enableOnFormTags: false }
  );

  // ESC thoát toàn màn hình, nhưng nhường quyền cho popup đang mở
  // (Swal / Dialog cũng dùng ESC để đóng)
  useHotkeys("escape", () => {
    if (document.querySelector('.swal2-container, .p-dialog, .p-sidebar')) return;
    setIsFullscreen(false);
  },
    { enableOnFormTags: false, enabled: isFullscreen }
  );

  /// Get dư liệu row được chọn
  useEffect(() => {
    if (!authorization) return;

    const externalEl = document.getElementById('external-events');
    if (!externalEl) return;

    // Tạo instance draggable
    const draggable = new Draggable(externalEl, {
      itemSelector: '.fc-event',
      eventData: (eventEl) => {
        const draggedData = selectedRows.length ? selectedRows : [];
        return {
          title:
            draggedData.length > 1
              ? `(${draggedData.length}) sản phẩm`
              : draggedData[0]?.product_code || 'Trống',
          extendedProps: { rows: draggedData },
        };
      },
    });

    // 🧹 Cleanup khi component unmount hoặc re-run effect
    return () => {
      draggable.destroy();
    };
  }, [authorization, selectedRows]);

  // Tự động cuộn đến Resource liên quan khi chọn dòng ở Sidebar (Chỉ dành cho Lịch Sản Xuất)
  useEffect(() => {
    if (selectedRows.length > 0) {
      const firstRow = selectedRows[0];
      const perms = firstRow.permisson_room;
      let targetResourceId = null;

      if (perms) {
        if (Array.isArray(perms) && perms.length > 0) {
          // Lấy ID từ mã code phòng (cần tìm trong resources)
          const target = resources.find(r => r.code === perms[0]);
          if (target) targetResourceId = target.id;
        } else if (typeof perms === "object") {
          targetResourceId = Object.keys(perms)[0];
        } else {
          targetResourceId = String(perms);
        }
      }

      if (targetResourceId) {
        setTimeout(() => {
          const api = calendarRef.current?.getApi();
          if (api?.view?.scrollToResource) {
            api.view.scrollToResource(targetResourceId);
          } else {
            const el = document.querySelector(`[data-resource-id="${targetResourceId}"]`);
            if (el) {
              el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
          }
        }, 150);
      }
    }
  }, [selectedRows, resources]);

  /// UseEffect cho render nut search
  useEffect(() => {
    // sau khi calendar render xong, inject vào toolbar
    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;

    const toolbarEl = document.querySelector(".fc-searchBox-button");

    const container = document.createElement("div");
    toolbarEl.appendChild(container);

    const root = ReactDOM.createRoot(container);
    root.render(
      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
        <CalendarSearchBox onSearch={handleSearch} />

      </div>

    );
    return () => {
      root.unmount();
      if (toolbarEl.contains(container)) {
        toolbarEl.removeChild(container);
      }
    };

  }, []);

  ///
  useEffect(() => {
    const toolbarEl = document.querySelector(".fc-fontSizeBox-button");
    if (!toolbarEl) return;

    const container = document.createElement("div");
    toolbarEl.appendChild(container);

    const root = ReactDOM.createRoot(container);
    root.render(<EventFontSizeInput fontSize={eventFontSize} setFontSize={setEventFontSize} />);

    return () => {
      root.unmount();
      toolbarEl.removeChild(container);
    };
  }, [eventFontSize]); // chỉ chạy 1 lần

  useEffect(() => {
    if (selectedRows.length > 0) {
      const firstRow = selectedRows[0];
      const permissions = firstRow.permisson_room || {};
      let firstRoomCode = null;

      // Xử lý cả trường hợp mảng hoặc object định mức
      if (Array.isArray(permissions)) {
        firstRoomCode = permissions[0];
      } else if (typeof permissions === "object" && Object.values(permissions).length > 0) {
        firstRoomCode = Object.values(permissions)[0];
      }

      if (firstRoomCode) {
        const resource = resources.find(r => r.code === firstRoomCode);
        if (resource) {
          setTimeout(() => {
            const api = calendarRef.current?.getApi();
            // Ưu tiên dùng API nội bộ của FullCalendar
            if (api?.view?.scrollToResource) {
              api.view.scrollToResource(resource.id);
            } else {
              // Fallback DOM cuộn an toàn không mất header
              const el = document.querySelector(`[data-resource-id="${resource.id}"]`);
              if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
              }
            }
          }, 100);
        }
      }
    }
  }, [selectedRows, resources]);

  ///
  const handleSearch = (query, direction = "next") => {
    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;

    const events = calendarApi.getEvents();

    const matches = events.filter(ev =>

      ev.title.toLowerCase().includes(query.toLowerCase())


    );


    // Nếu không tìm thấy
    if (matches.length === 0) {
      Swal.fire({
        icon: "info",
        title: "Không tìm thấy",
        text: "Không có sự kiện nào khớp.",
        confirmButtonText: "OK",
      });
      clearHighlights();
      searchResultsRef.current = [];
      currentIndexRef.current = -1;
      lastQueryRef.current = "";
      return;
    }

    // Nếu query mới, reset
    if (query !== lastQueryRef.current) {
      searchResultsRef.current = matches;
      currentIndexRef.current = 0;
      lastQueryRef.current = query;
    } else {
      // Next hoặc Previous
      if (direction === "next") {
        currentIndexRef.current = (currentIndexRef.current + 1) % matches.length;
      } else if (direction === "prev") {
        currentIndexRef.current =
          (currentIndexRef.current - 1 + matches.length) % matches.length;
      }
    }

    highlightAllEvents();
  };

  /// --- Highlight tất cả sự kiện ---
  const highlightAllEvents = () => {
    const matches = searchResultsRef.current;
    if (!matches || matches.length === 0) return;

    // Xoá highlight cũ
    clearHighlights();

    matches.forEach((ev, index) => {
      const el = document.querySelector(`[data-event-id="${ev.id}"]`);
      if (el) {
        if (index === currentIndexRef.current) {
          el.classList.add("highlight-current-event"); // màu đậm
          scrollToEvent(el);
        } else {
          el.classList.add("highlight-event"); // màu nhạt
        }
      }
    });
  };

  /// --- Xoá highlight ---
  const clearHighlights = () => {
    document.querySelectorAll(".highlight-event, .highlight-current-event").forEach(el => {
      el.classList.remove("highlight-event", "highlight-current-event");
    });
  };

  // / --- Scroll sự kiện hiện tại vào view ---
  const scrollToEvent = (el) => {
    if (!el) return;

    el.scrollIntoView({
      behavior: "auto", // không smooth để tránh rung
      block: "center",
      inline: "center",
    });

    setTimeout(() => {
      window.scrollBy({ top: -50, left: -500, behavior: "auto" });
    }, 1);

  };

  const handleNextMoldWarning = () => {
    if (moldWarningEvents.length === 0) return;

    // Lấy danh sách resourceId của các event trùng khuôn
    const resourceIds = [...new Set(moldWarningEvents.map(e => String(e.resourceId)))];

    // Tìm các resource tương ứng
    const affectedResources = resources.filter(r => resourceIds.includes(String(r.id)));

    // Lấy tên phòng (stage_name) và tên thiết bị (title)
    const affectedStages = [...new Set(affectedResources.map(r => r.stage_name).filter(Boolean))];
    const affectedTitles = [...new Set(affectedResources.map(r => r.title).filter(Boolean))];

    // Cập nhật filter
    setSelectedStagesFilter(affectedStages.length > 0 ? affectedStages : null);
    setSelectedRoomsFilter(affectedTitles.length > 0 ? affectedTitles : null);

    // Chuyển tới index tiếp theo
    let nextIndex = moldWarningIndex + 1;
    if (nextIndex >= moldWarningEvents.length) {
      nextIndex = 0;
    }
    setMoldWarningIndex(nextIndex);

    const ev = moldWarningEvents[nextIndex];
    if (ev) {
      setTimeout(() => {
        const api = calendarRef.current?.getApi();
        if (api?.view?.scrollToResource) {
          api.view.scrollToResource(ev.resourceId);
        }
        clearHighlights();
        setTimeout(() => {
          const el = document.querySelector(`[data-event-id="${ev.id}"]`);
          if (el) {
            el.classList.add("highlight-current-event");
            scrollToEvent(el);
          }
        }, 300);
      }, 100);
    }
  };

  // Lọc về các phòng có lịch trùng giờ rồi lần lượt nhảy tới từng chỗ trùng
  const handleNextOverlap = () => {
    const spots = overlapInfo.spots;
    if (spots.length === 0) return;
    if (!showOverlapMarks) setShowOverlapMarks(true);

    const resourceIds = new Set(spots.map(s => String(s.resourceId)));
    const affectedResources = resources.filter(r => resourceIds.has(String(r.id)));
    const affectedStages = [...new Set(affectedResources.map(r => r.stage_name).filter(Boolean))];
    const affectedTitles = [...new Set(affectedResources.map(r => r.title).filter(Boolean))];
    setSelectedStagesFilter(affectedStages.length > 0 ? affectedStages : null);
    setSelectedRoomsFilter(affectedTitles.length > 0 ? affectedTitles : null);

    const nextIndex = overlapIndex + 1 >= spots.length ? 0 : overlapIndex + 1;
    setOverlapIndex(nextIndex);

    const spot = spots[nextIndex];
    setTimeout(() => {
      const api = calendarRef.current?.getApi();
      if (api?.view?.scrollToResource) {
        api.view.scrollToResource(spot.resourceId);
      }
      clearHighlights();
      setTimeout(() => {
        const el = document.querySelector(`.fc-event[data-event-id="${spot.id}"]`);
        if (el) {
          el.classList.add("highlight-current-event");
          scrollToEvent(el);
        }
      }, 300);
    }, 100);
  };

  const handleShowList = () => {
    if (!authorization) return;

    setShowSidebar(true);
  }

  ///  Thay đôi khung thời gian
  const handleViewChange = useCallback(async (viewType = null, action = null, gotoDate = null) => {

    const api = calendarRef.current?.getApi();
    if (!api) return;
    try {
      Swal.fire({
        title: "Đang tải dữ liệu...",
        html: `
          <div style="margin-top: 10px; font-size: 14px; color: #555;">Đang lấy dữ liệu từ máy chủ...</div>
          <div style="width: 100%; background-color: #e9ecef; border-radius: 4px; margin-top: 15px; overflow: hidden; height: 12px;">
            <div id="swal-progress-bar" style="width: 0%; height: 100%; background-color: #3b82f6; transition: width 0.2s ease;"></div>
          </div>
          <div id="swal-progress-text" style="margin-top: 5px; font-size: 12px; font-weight: bold; color: #3b82f6;">0%</div>
        `,
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
          const progressBar = document.getElementById('swal-progress-bar');
          const progressText = document.getElementById('swal-progress-text');
          let currentProgress = 0;

          window.calendarFakeProgress = setInterval(() => {
            if (currentProgress < 90) {
              const increment = Math.max(1, Math.floor((90 - currentProgress) / 5));
              currentProgress += increment;
              if (progressBar) progressBar.style.width = currentProgress + '%';
              if (progressText) progressText.textContent = currentProgress + '%';
            }
          }, 150);
        },
        willClose: () => {
          if (window.calendarFakeProgress) clearInterval(window.calendarFakeProgress);
        }
      });

      // 🔹 1. Thay đổi view nếu có yêu cầu
      if (action === "range" && gotoDate) {
        // Khoảng tuỳ chọn: gotoDate = { start, end } (end không tính)
        api.changeView(viewType || 'resourceTimelineCustom', gotoDate);
      } else if (viewType && api.view.type !== viewType) {
        api.changeView(viewType);
      }

      // 🔹 2. Điều hướng ngày
      if (api.view.type.startsWith('resourceTimelineCustom') && (['prev', 'next', 'today'].includes(action) || (action === 'goto' && gotoDate))) {
        // View theo visibleRange không tự prev/next/gotoDate được: dịch cả khoảng, giữ nguyên độ dài
        const { activeStart: s, activeEnd: e, type: t } = api.view;
        const len = Math.round((e - s) / 86400000);
        let ns;
        if (action === 'today') { ns = new Date(); ns.setHours(0, 0, 0, 0); }
        else if (action === 'goto') {
          const g = new Date(gotoDate); g.setHours(0, 0, 0, 0);
          if (g >= s && g < e) { ns = new Date(s); } // đã nằm trong khoảng đang xem
          else { ns = g; ns.setDate(ns.getDate() - 1); }
        }
        else { ns = new Date(s); ns.setDate(ns.getDate() + (action === 'next' ? len : -len)); }
        const ne = new Date(ns); ne.setDate(ne.getDate() + len);
        api.changeView(t, { start: ns, end: ne });
      }
      else if (action === "prev") api.prev();
      else if (action === "next") api.next();
      else if (action === "today") api.today();
      else if (action === "goto" && gotoDate) api.gotoDate(gotoDate); // WeighAssist: tới khối cân nháp

      // 🔹 3. Lấy khoảng thời gian hiện tại sau khi chuyển view
      const { activeStart, activeEnd, type: currentView } = api.view;

      const cleaningHidden = JSON.parse(sessionStorage.getItem('cleaningHidden'));
      const theoryHidden = JSON.parse(sessionStorage.getItem('theoryHidden'));

      // 🔹 4. Gọi API backend
      const { data } = await axios.post(`/Schedual/view`, {
        startDate: toLocalISOString(activeStart),
        endDate: toLocalISOString(activeEnd),
        viewtype: currentView,
        clearning: true,
        theory: theoryHidden,
      });

      let cleanData = data;
      if (typeof cleanData === "string") {
        cleanData = JSON.parse(cleanData.replace(/^<!--.*?-->/, "").trim());
      }
      // 🔹 5. Cập nhật dữ liệu mới
      setEvents(cleanData.events);
      setResources(cleanData.resources);
      if (cleanData.personnel_events) {
        setPersonnelEvents(cleanData.personnel_events);
      }
      setRunningEvents(cleanData.running_events || []);
      setSumBatchByStage(cleanData.sumBatchByStage);
      setViewName(viewType);

      return cleanData;
    } finally {
      Swal.close();
    }
  }, []);

  /// Làm mới dữ liệu chạy ngầm: không hiện hộp thoại, không đổi khung thời gian,
  /// giữ nguyên vị trí cuộn để người dùng vẫn đứng đúng chỗ đang xem.
  const isRefreshingRef = useRef(false);
  const handleSilentRefresh = async () => {
    const api = calendarRef.current?.getApi();
    if (!api || isRefreshingRef.current) return;

    if (pendingChanges.length > 0) {
      const { isConfirmed } = await Swal.fire({
        icon: 'warning',
        title: 'Có thay đổi chưa lưu',
        text: `Còn ${pendingChanges.length} lịch đã kéo thả nhưng chưa lưu. Làm mới sẽ hiển thị lại dữ liệu trên máy chủ. Tiếp tục?`,
        showCancelButton: true,
        confirmButtonText: 'Làm mới',
        cancelButtonText: 'Hủy',
      });
      if (!isConfirmed) return;
    }

    const btn = document.querySelector('.fc-refreshData-button');
    const scrollers = Array.from(document.querySelectorAll('.fc .fc-scroller'));
    const savedScroll = scrollers.map(el => [el, el.scrollTop, el.scrollLeft]);

    isRefreshingRef.current = true;
    btn?.classList.add('is-refreshing');
    try {
      const { activeStart, activeEnd, type: currentView } = api.view;
      const { data } = await axios.post(`/Schedual/view`, {
        startDate: toLocalISOString(activeStart),
        endDate: toLocalISOString(activeEnd),
        viewtype: currentView,
        clearning: true,
        theory: JSON.parse(sessionStorage.getItem('theoryHidden')),
      });

      let cleanData = data;
      if (typeof cleanData === "string") {
        cleanData = JSON.parse(cleanData.replace(/^<!--.*?-->/, "").trim());
      }
      setEvents(cleanData.events);
      setResources(cleanData.resources);
      if (cleanData.personnel_events) {
        setPersonnelEvents(cleanData.personnel_events);
      }
      setRunningEvents(cleanData.running_events || []);
      setSumBatchByStage(cleanData.sumBatchByStage);

      // Chờ lịch vẽ lại xong rồi trả thanh cuộn về đúng chỗ cũ
      requestAnimationFrame(() => requestAnimationFrame(() => {
        savedScroll.forEach(([el, top, left]) => {
          if (el.isConnected) {
            el.scrollTop = top;
            el.scrollLeft = left;
          }
        });
      }));

      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Đã cập nhật dữ liệu',
        showConfirmButton: false,
        timer: 1500,
      });
    } catch (err) {
      console.error(err);
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'error',
        title: 'Không tải được dữ liệu mới',
        showConfirmButton: false,
        timer: 2500,
      });
    } finally {
      isRefreshingRef.current = false;
      btn?.classList.remove('is-refreshing');
    }
  };

  const toggleCleaningEvents = () => {
    const newHidden = !isCleaningHidden;
    setIsCleaningHidden(newHidden);
    sessionStorage.setItem('cleaningHidden', JSON.stringify(newHidden));
    // No handleViewChange call needed anymore for this toggle
  };


  const toggleHistoryHover = () => {
    const newState = !showHistoryHover;
    setShowHistoryHover(newState);
    sessionStorage.setItem('showHistoryHover', JSON.stringify(newState));
    if (!newState) {
      setShowHistoryDialog(false);
    }
  };

  // Cập nhật màu nền nút historyToggle khi showHistoryHover thay đổi
  useEffect(() => {
    const btn = document.querySelector('.fc-historyToggle-button');
    if (!btn) return;
    if (showHistoryHover) {
      btn.style.backgroundColor = '#51f50bff'; // amber/vàng khi bật
      btn.style.borderColor = '#51f50bff';
      btn.style.color = '#fff';
    } else {
      btn.style.backgroundColor = '';
      btn.style.borderColor = '';
      btn.style.color = '';
    }
  }, [showHistoryHover]);

  // Cập nhật màu nền nút cascadeToggle khi isCascadeMode thay đổi
  useEffect(() => {
    const btn = document.querySelector('.fc-cascadeToggle-button');
    if (!btn) return;
    if (isCascadeMode) {
      btn.style.backgroundColor = '#51f50bff';
      btn.style.borderColor = '#51f50bff';
      btn.style.color = '#fff';
    } else {
      btn.style.backgroundColor = '';
      btn.style.borderColor = '';
      btn.style.color = '';
    }
  }, [isCascadeMode]);

  // Cập nhật màu nền nút hiddenClearning khi isCleaningHidden thay đổi
  useEffect(() => {
    const btn = document.querySelector('.fc-hiddenClearning-button');
    if (!btn) return;
    if (isCleaningHidden) {
      btn.style.backgroundColor = '#51f50bff';
      btn.style.borderColor = '#51f50bff';
      btn.style.color = '#fff';
    } else {
      btn.style.backgroundColor = '';
      btn.style.borderColor = '';
      btn.style.color = '';
    }
  }, [isCleaningHidden]);

  // Cập nhật màu nền nút ShowBadge khi showRenderBadge thay đổi
  useEffect(() => {
    const btn = document.querySelector('.fc-ShowBadge-button');
    if (!btn) return;
    if (showRenderBadge) {
      btn.style.backgroundColor = '#51f50bff';
      btn.style.borderColor = '#51f50bff';
      btn.style.color = '#fff';
    } else {
      btn.style.backgroundColor = '';
      btn.style.borderColor = '';
      btn.style.color = '';
    }
  }, [showRenderBadge]);

  // Cập nhật màu nền nút detailToggle khi showDetailHover thay đổi
  useEffect(() => {
    const btn = document.querySelector('.fc-detailToggle-button');
    if (!btn) return;
    if (showDetailHover) {
      btn.style.backgroundColor = '#51f50bff';
      btn.style.borderColor = '#51f50bff';
      btn.style.color = '#fff';
    } else {
      btn.style.backgroundColor = '';
      btn.style.borderColor = '';
      btn.style.color = '';
    }
  }, [showDetailHover]);

  // const toggleTheoryEvents = () => {

  //   const current = JSON.parse(sessionStorage.getItem('theoryHidden'));
  //   const newTheory = !current;
  //   sessionStorage.setItem('theoryHidden', JSON.stringify(newTheory));
  //   handleViewChange(null, null);
  // };

  const toggleTheoryEvents = () => {
    const current = Number(sessionStorage.getItem('theoryHidden')) || 0;
    const next = (current + 1) % 3; // 0 → 1 → 2 → 0

    sessionStorage.setItem('theoryHidden', next);

    handleViewChange(null, null);
  };

  const toggleCascadeMode = () => {
    const newState = !isCascadeMode;
    setIsCascadeMode(newState);
    sessionStorage.setItem('cascadeMode', JSON.stringify(newState));
  };

  /// Tô màu các event trùng khớp
  const handleEventHighlightGroup = (event, isCtrlPressed = false) => {
    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;

    const pm = event.extendedProps.plan_master_id;

    if (!isCtrlPressed) {
      searchResultsRef.current = [];
      currentIndexRef.current = -1;
    }

    // Lấy tất cả event có cùng plan_master_id
    const matches = calendarApi.getEvents().filter(
      ev => ev.extendedProps.plan_master_id === pm
    );

    // Gộp vào danh sách (tránh trùng nếu đã có)
    matches.forEach(m => {
      if (!searchResultsRef.current.some(ev => ev.id === m.id)) {
        searchResultsRef.current.push(m);
      }
    });

    // Sau khi có matches
    const matchedSelection = matches.map(ev => ({
      id: ev.id,
      stage_code: ev.extendedProps.stage_code,
      plan_master_id: ev.extendedProps.plan_master_id
    }));
    setSelectedEvents(matchedSelection);
    selectedEventsRef.current = matchedSelection;

    // Đặt index ở phần tử đầu tiên
    currentIndexRef.current = searchResultsRef.current.length > 0 ? 0 : -1;

    highlightAllEvents();
  };

  // Nhân Dữ liệu để tạo mới event
  const handleEventReceive = async (info) => {

    // chưa chọn row
    //if (!info?.event || !calendarRef?.current) return;

    const start = info.event.start;
    const now = new Date();
    const resourceId = info.event.getResources?.()[0]?.id ?? null;
    const slotDuration = calendarRef.current?.getApi().currentData.options.slotDuration['days'];

    info.event.remove();

    if (selectedRows.length === 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Vui Lòng Chọn Sản Phẩm Muốn Sắp Lịch',
        timer: 1000,
        showConfirmButton: false,
      });
      return false
    }
    if (weighOnly && (selectedRows.some(row => Number(row.stage_code) !== 9
        && !((hasSpScope && Number(row.stage_code) === 10 && row.packaging_mode === 'offline') || (hasWeighScope && isWeighStage(row.stage_code))))
      || !isOwnRoomStage(resources.find(r => String(r.id) === String(resourceId))?.stage_code))) {
      Swal.fire({
        icon: 'warning', title: scopeMsg, text: scopeKind === 'both'
          ? 'Chỉ chọn lô công đoạn cân (thả vào phòng cân), lô ĐGTC có ĐGSC ở phòng Offline (thả vào khu ĐGTC) hoặc Sự Kiện Khác.'
          : scopeKind === 'sp'
          ? 'Chỉ chọn lô ĐGTC có ĐGSC ở phòng Offline (nhãn Offline) hoặc Sự Kiện Khác và thả vào khu ĐGTC.'
          : 'Chỉ chọn lô công đoạn cân hoặc Sự Kiện Khác và thả vào phòng cân.'
      });
      return false
    }
    // Lấy định mức phòng trực tiếp từ bảng quota (dữ liệu mới nhất, không dùng biến quota đã load sẵn)
    let quotaRows = selectedRows;

    try {
      const { data } = await axios.post('/Schedual/checkQuotaRoom', {
        products: selectedRows.map(row => ({
          id: row.id,
          stage_code: row.stage_code,
          weigh_index: row.weigh_index ?? 1,  // Cân NL nhiều lần: phòng theo định mức của lần cân
          intermediate_code: row.intermediate_code,
          finished_product_code: row.finished_product_code,
        }))
      });

      const quotaMap = new Map((data?.products ?? []).map(p => [String(p.id), p]));

      quotaRows = selectedRows.map(row => {
        const fresh = quotaMap.get(String(row.id));

        return fresh
          ? { ...row, permisson_room: fresh.permisson_room, permisson_room_filter: fresh.permisson_room_filter }
          : row;
      });
    } catch (error) {
      Swal.fire({
        icon: 'error',
        title: 'Không Kiểm Tra Được Định Mức Phòng',
        timer: 1500,
        showConfirmButton: false,
      });
      return false;
    }

    // chưa định mức
    if (Object.keys(quotaRows[0].permisson_room || {}).length == 0 && quotaRows[0].stage_code !== 9) {
      Swal.fire({
        icon: 'warning',
        title: 'Sản Phẩm Chưa Được Định Mức',
        timer: 1000,
        showConfirmButton: false,
      });
      return false;
    }

    // Phòng được chọn và định mực k giống
    const hasPermission = quotaRows.some(row => {
      if (!row.permisson_room) return false;

      if (Array.isArray(row.permisson_room)) {
        // Nếu backend trả mảng thì check trực tiếp
        return row.permisson_room.includes(resourceId);
      } else if (typeof row.permisson_room === "object") {
        // Nếu backend trả object {id_room: code}
        return Object.keys(row.permisson_room).includes(String(resourceId));
      }
      return false;
    });

    if (!hasPermission && selectedRows[0].stage_code < 8) {
      Swal.fire({
        icon: "warning",
        title: "Sản Phẩm Sắp Lịch Không Đúng Phòng Đã Định Mức",
        timer: 1000,
        showConfirmButton: false,
      });

      return false;
    }

    if (start <= now) {
      Swal.fire({
        icon: "warning",
        title: "Thời gian bắt đầu nhỏ hơn thời gian hiện tại!",
        timer: 1000,
        showConfirmButton: false,
      });
      return false;
    }


    const { activeStart, activeEnd, type: view_type, props: viewProps } = calendarRef.current?.getApi().view;

    let finalSelectedRows = [...quotaRows];
    if (finalSelectedRows.length === 1 && finalSelectedRows[0].main_parkaging_id && finalSelectedRows[0].stage_code === 7) {
      const mainId = finalSelectedRows[0].main_parkaging_id;
      const relatedRows = plan.filter(p => p.main_parkaging_id === mainId && p.stage_code === 7);
      if (relatedRows.length > 0) {
        finalSelectedRows = relatedRows;
      }
    }

    if (selectedRows[0].stage_code !== 8) {

      axios.put('/Schedual/store', {
        room_id: resourceId,
        stage_code: selectedRows[0].stage_codes,
        start: moment(start).format("YYYY-MM-DD HH:mm:ss"),
        products: finalSelectedRows,
        startDate: toLocalISOString(activeStart),
        endDate: toLocalISOString(activeEnd),
        offdate: offDays,
        multiStage: multiStage,
        slotDuration: slotDuration
      })
        .then(res => {
          let data = res.data;
          if (typeof data === "string") {
            data = data.replace(/^<!--.*?-->/, "").trim();
            data = JSON.parse(data);
          }

          setEvents(data.events);
          if (data.resources) setResources(data.resources);
          setSumBatchByStage(data.sumBatchByStage);
          setPlan(data.plan);
          showSecondaryWarnings(data.secondary_warnings, data.print_warnings);


          setSelectedRows([]);
        })
        .catch(err => {
          // Lỗi tạo lịch
          Swal.fire({
            icon: 'error',
            title: 'Không tạo được lịch',
            text: err.response?.data?.message || err.message || 'Lỗi không xác định',
          });
        });
    } else if (selectedRows[0].stage_code == 8) {

      axios.put('/Schedual/store_maintenance', {
        stage_code: 8,
        start: moment(start).format("YYYY-MM-DD HH:mm:ss"),
        products: selectedRows,
        is_HVAC: selectedRows[0]?.is_HVAC ?? false,
        startDate: toLocalISOString(activeStart),
        endDate: toLocalISOString(activeEnd),
      })
        .then(res => {
          let data = res.data;
          if (typeof data === "string") {
            data = data.replace(/^<!--.*?-->/, "").trim();
            data = JSON.parse(data);
          }
          setEvents(data.events);
          if (data.resources) setResources(data.resources);
          setSumBatchByStage(data.sumBatchByStage);
          setPlan(data.plan);

          setSelectedRows([]);
        })
        .catch(err => {
          // Lỗi tạo lịch bảo trì
        });
    }
  };

  const timeToMilliseconds = (time) => {
    if (typeof time === 'number') {
      return time * 3600 * 1000;
    }
    if (typeof time !== 'string' || !time.includes(':')) {
      return 0;
    }
    const [h, m] = time.split(":").map(Number);
    return (h * 3600 + m * 60) * 1000;
  };

  const buildOffRanges = (offDays) => {
    if (!Array.isArray(offDays)) return [];

    return offDays.map(d => {
      const start = new Date(`${d}T06:00:00`);
      const end = new Date(start.getTime() + 24 * 60 * 60 * 1000);

      return { start, end };
    }).sort((a, b) => a.start - b.start);
  };

  // =========================================================================
  // Kiểm tra sự kiện chồng chất trên cùng resource (cả trước và sau)
  // Trả về mảng { event, overlap: 'before'|'after'|'full' }
  // =========================================================================
  const detectOverlappingEvents = (changedEvent, allEvents) => {
    const resId = changedEvent.getResources?.()[0]?.id ?? changedEvent.resourceId ?? changedEvent._def?.resourceIds?.[0];
    if (!resId) {

      return [];
    }

    const newStart = changedEvent.start.getTime();
    const newEnd = changedEvent.end ? changedEvent.end.getTime() : newStart;


    const conflicts = [];
    allEvents.forEach(ev => {
      if (String(ev.id) === String(changedEvent.id)) return;
      // Bỏ qua sự kiện đã hoàn thành
      if (ev.extendedProps?.finished == 1) return;
      // Bỏ qua event cleaning (chúng follow event chính)
      // if (String(ev.id).endsWith('-cleaning')) return;

      const evRes = ev.getResources?.()[0]?.id ?? ev.resourceId ?? ev._def?.resourceIds?.[0];
      if (evRes !== resId) return;

      const evStart = ev.start ? ev.start.getTime() : 0;
      const evEnd = ev.end ? ev.end.getTime() : evStart;

      // Kiểm tra chồng lấn: hai khoảng [newStart, newEnd) và [evStart, evEnd) overlap khi:
      const overlaps = newStart < evEnd && newEnd > evStart;

      if (overlaps) {
        conflicts.push(ev);
      }
    });

    return conflicts;
  };

  const findNextAvailableSlot = (machineId, durationMs, earliestStart, allEvents, offRanges, ignoreIds = [], updatedTimesById = {}) => {
    let currentStart = new Date(earliestStart);
    currentStart = skipOffDays(currentStart, offRanges);
    const ignoreIdsSet = new Set(ignoreIds.map(id => String(id)));

    const machineEvents = allEvents.filter(e => {
      if (e.getResources && e.getResources()[0]?.id !== machineId && e.resourceId !== machineId) return false;
      if (ignoreIdsSet.has(String(e.id))) return false;

      let eEnd = new Date(e.end);
      if (updatedTimesById[e.id]) {
        eEnd = new Date(updatedTimesById[e.id].end);
      }
      return eEnd > currentStart;
    }).map(e => {
      let start = new Date(e.start);
      let end = new Date(e.end);
      if (updatedTimesById[e.id]) {
        start = new Date(updatedTimesById[e.id].start);
        end = new Date(updatedTimesById[e.id].end);
      }
      return { start, end };
    }).sort((a, b) => a.start - b.start);

    for (let i = 0; i < machineEvents.length; i++) {
      const ev = machineEvents[i];
      const evStart = ev.start;
      const evEnd = ev.end;

      let potentialEnd = new Date(currentStart.getTime() + durationMs);
      potentialEnd = skipOffDays(potentialEnd, offRanges);

      let remainingMs = durationMs;
      let tempStart = new Date(currentStart);
      let loopCount = 0;
      while (remainingMs > 0) {
        if (++loopCount > 2000) { console.error("Infinite loop in findNextAvailableSlot"); break; }
        let tempEnd = new Date(tempStart.getTime() + remainingMs);
        let crossedOff = offRanges.find(off => off.end > tempStart && off.start < tempEnd);
        if (crossedOff) {
          let chunk = crossedOff.start.getTime() - tempStart.getTime();
          if (chunk > 0) remainingMs -= chunk;
          tempStart = new Date(crossedOff.end);
        } else {
          tempStart = tempEnd;
          remainingMs = 0;
        }
      }
      potentialEnd = tempStart;

      if (potentialEnd <= evStart) {
        return { start: currentStart, end: potentialEnd };
      }

      if (evEnd > currentStart) {
        currentStart = new Date(evEnd);
        currentStart = skipOffDays(currentStart, offRanges);
      }
    }

    let remainingMs = durationMs;
    let tempStart = new Date(currentStart);
    while (remainingMs > 0) {
      let tempEnd = new Date(tempStart.getTime() + remainingMs);
      let crossedOff = offRanges.find(off => off.end > tempStart && off.start < tempEnd);
      if (crossedOff) {
        let chunk = crossedOff.start.getTime() - tempStart.getTime();
        if (chunk > 0) remainingMs -= chunk;
        tempStart = new Date(crossedOff.end);
      } else {
        tempStart = tempEnd;
        remainingMs = 0;
      }
    }
    return { start: currentStart, end: tempStart };
  };

  const skipOffDaysBackward = (date, offRanges) => {
    let newDate = new Date(date);
    let crossed = true;
    while (crossed) {
      crossed = false;
      for (let off of offRanges) {
        if (newDate > off.start && newDate <= off.end) {
          newDate = new Date(off.start);
          crossed = true;
          break;
        }
      }
    }
    return newDate;
  };

  const findPreviousAvailableSlot = (machineId, durationMs, latestEnd, allEvents, offRanges, ignoreIds = [], updatedTimesById = {}) => {
    let currentEnd = new Date(latestEnd);
    currentEnd = skipOffDaysBackward(currentEnd, offRanges);
    const ignoreIdsSet = new Set(ignoreIds.map(id => String(id)));

    const machineEvents = allEvents.filter(e => {
      if (e.getResources && String(e.getResources()[0]?.id) !== String(machineId) && String(e.resourceId) !== String(machineId)) return false;
      if (ignoreIdsSet.has(String(e.id))) return false;

      let eStart = new Date(e.start);
      if (updatedTimesById[e.id]) {
        eStart = new Date(updatedTimesById[e.id].start);
      }
      return eStart < currentEnd;
    }).map(e => {
      let start = new Date(e.start);
      let end = new Date(e.end);
      if (updatedTimesById[e.id]) {
        start = new Date(updatedTimesById[e.id].start);
        end = new Date(updatedTimesById[e.id].end);
      }
      return { start, end };
    }).sort((a, b) => b.end - a.end); // Giảm dần theo thời gian kết thúc

    for (let i = 0; i < machineEvents.length; i++) {
      const ev = machineEvents[i];
      const evStart = ev.start;
      const evEnd = ev.end;

      let remainingMs = durationMs;
      let tempEnd = new Date(currentEnd);
      let loopCount = 0;
      while (remainingMs > 0) {
        if (++loopCount > 2000) { console.error("Infinite loop in findPreviousAvailableSlot"); break; }
        let tempStart = new Date(tempEnd.getTime() - remainingMs);
        let crossedOff = offRanges.find(off => off.start < tempEnd && off.end > tempStart);
        if (crossedOff) {
          let chunk = tempEnd.getTime() - crossedOff.end.getTime();
          if (chunk > 0) remainingMs -= chunk;
          tempEnd = new Date(crossedOff.start);
        } else {
          tempEnd = tempStart;
          remainingMs = 0;
        }
      }
      let potentialStart = tempEnd;

      if (potentialStart >= evEnd) {
        return { start: potentialStart, end: currentEnd };
      }

      if (evStart < currentEnd) {
        currentEnd = new Date(evStart);
        currentEnd = skipOffDaysBackward(currentEnd, offRanges);
      }
    }

    let remainingMs = durationMs;
    let tempEnd = new Date(currentEnd);
    while (remainingMs > 0) {
      let tempStart = new Date(tempEnd.getTime() - remainingMs);
      let crossedOff = offRanges.find(off => off.start < tempEnd && off.end > tempStart);
      if (crossedOff) {
        let chunk = tempEnd.getTime() - crossedOff.end.getTime();
        if (chunk > 0) remainingMs -= chunk;
        tempEnd = new Date(crossedOff.start);
      } else {
        tempEnd = tempStart;
        remainingMs = 0;
      }
    }

    return { start: tempEnd, end: currentEnd };
  };

  const handlePreviewChain = async (targetEvent) => {
    const calendarApi = calendarRef.current.getApi();
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));

    let isSelected = selectedEvents.some(e => String(e.id) === String(targetEvent.id));
    let anchors = isSelected && selectedEvents.length > 0
      ? selectedEvents.map(e => allEvents.find(ev => String(ev.id) === String(e.id))).filter(Boolean)
      : [targetEvent];

    if (anchors.length === 0) return;

    let updates = [];
    let updatedTimesById = {};

    const pmIds = anchors.map(a => String(a.extendedProps.plan_master_id));
    window.previewPlanMasterIds = pmIds; // Lưu vào biến toàn cục để eventContent đọc và tô bóng
    previewTargetRef.current = targetEvent; // Lưu target để scrollToSelectedEvent dùng

    let targetStart = new Date(targetEvent.start);
    let viewStart = !isNaN(targetStart.getTime())
      ? new Date(new Date(targetStart).setMonth(targetStart.getMonth() - 1))
      : new Date();

    // gotoDate TRƯỚC khi handleViewChange để FC tính activeStart/activeEnd đúng range
    calendarRef.current?.getApi().gotoDate(viewStart);

    // Fetch dữ liệu 3 tháng MỚI NHẤT
    let cleanData = await handleViewChange('resourceTimelineQuarter4h');

    if (cleanData && cleanData.events && cleanData.resources) {
      // Tìm TẤT CẢ các event liên quan trong mảng data mới fetch (bao phủ cả 3 tháng và mọi phòng)
      let relatedEvents = cleanData.events.filter(e => pmIds.includes(String(e.plan_master_id)));

      // Trích xuất ID phòng từ dữ liệu gốc
      const relatedResourceIds = [...new Set(relatedEvents.map(e => String(e.resourceId)).filter(id => id !== "undefined" && id !== "null"))];

      // Tìm tên phòng tương ứng để set filter
      const filteredTitles = cleanData.resources.filter(r => relatedResourceIds.includes(String(r.id))).map(r => r.title);

      if (filteredTitles.length > 0) {
        setSelectedRoomsFilter(filteredTitles);
      }
    }
  };

  const scrollToSpecificEvent = (eventId, targetStart) => {
    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi || !eventId) return;

    if (targetStart) {
      const { activeStart, activeEnd } = calendarApi.view;
      const evDate = new Date(targetStart);
      if (evDate < activeStart || evDate >= activeEnd) {
        calendarApi.gotoDate(evDate);
      }
    }

    const doScroll = () => {
      const eventEl = document.querySelector(`[data-event-id="${eventId}"]`);
      if (!eventEl) return false;

      const scrollerEl = eventEl.closest('.fc-scroller');
      if (!scrollerEl) return false;

      const eventRect = eventEl.getBoundingClientRect();
      const scrollerRect = scrollerEl.getBoundingClientRect();

      // Cuộn ngang
      const currentScrollLeft = scrollerEl.scrollLeft;
      const newScrollLeft = currentScrollLeft + (eventRect.left - scrollerRect.left) - (scrollerRect.width / 2) + (eventRect.width / 2);

      // Cuộn dọc
      const currentScrollTop = scrollerEl.scrollTop;
      const newScrollTop = currentScrollTop + (eventRect.top - scrollerRect.top) - (scrollerRect.height / 2) + (eventRect.height / 2);

      scrollerEl.scrollTo({ left: newScrollLeft, top: newScrollTop, behavior: 'smooth' });
      return true;
    };

    setTimeout(() => {
      if (!doScroll()) setTimeout(doScroll, 600);
    }, 150);
  };

  // Cuộn lịch đến sự kiện đang được chọn đầu tiên trong selectedEvents
  const scrollToSelectedEvent = () => {
    const targetId = previewTargetRef.current?.id ?? selectedEvents[0]?.id;
    const targetStart = previewTargetRef.current?.start ?? selectedEvents[0]?.start;
    scrollToSpecificEvent(targetId, targetStart);
  };

  // Cuộn lịch đến sự kiện đầu tiên có lỗi đen
  const scrollToFirstBlackViolation = () => {
    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));
    const firstViolation = allEvents.find(e => (e.backgroundColor && e.backgroundColor.toLowerCase() === '#4d4b4bff') || (e.extendedProps?.violation_colors?.includes('#4d4b4bff')));
    if (firstViolation) {
      scrollToSpecificEvent(firstViolation.id, firstViolation.start);
    } else {
      Swal.fire("Thông báo", "Không tìm thấy sự kiện nào có lỗi chuỗi trên lịch hiện tại.", "info");
    }
  };

  const handleSmartRippleShift = async (targetEvent) => {
    Swal.fire({
      title: "Đang xử lý...",
      html: "Vui lòng đợi trong khi hệ thống điều chỉnh chuỗi.",
      allowOutsideClick: false,
      showConfirmButton: false,
      didOpen: () => {
        Swal.showLoading();
      }
    });

    // Cho phép trình duyệt render UI loading trước khi xử lý nặng
    await new Promise(resolve => setTimeout(resolve, 50));

    const calendarApi = calendarRef.current.getApi();
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));

    let isSelected = selectedEvents.some(e => String(e.id) === String(targetEvent.id));
    let anchors = isSelected && selectedEvents.length > 0
      ? selectedEvents.map(e => allEvents.find(ev => String(ev.id) === String(e.id))).filter(Boolean)
      : [targetEvent];

    if (anchors.length === 0) return;


    const offRanges = offDays.map(d => {
      const start = new Date(`${d}T06:00:00`);
      const end = new Date(start.getTime() + 24 * 60 * 60 * 1000);
      return { start, end };
    }).sort((a, b) => a.start - b.start);

    let updates = [];
    let updatedTimesById = {};

    // Tập hợp ID của các anchor (cố định, không được di chuyển)
    const anchorIds = new Set(anchors.map(a => String(a.id)));

    // Đăng ký anchor vào updatedTimesById để các bước sau không dịch chuyển chúng
    anchors.forEach(a => {
      updatedTimesById[String(a.id)] = { start: new Date(a.start), end: new Date(a.end) };
      let anchorCleaning = allEvents.find(e => String(e.id) === String(a.id).replace('-main', '-cleaning'));
      if (anchorCleaning) {
        updatedTimesById[String(anchorCleaning.id)] = { start: new Date(anchorCleaning.start), end: new Date(anchorCleaning.end) };
      }
    });

    // ==================================================================
    // BƯỚC 1A: Tìm successor bị lỗi đen (anchor kết thúc sau khi successor bắt đầu)
    // → Đẩy successor về tương lai (FORWARD CASCADE)
    // ==================================================================
    const forwardViolationIds = new Set(); // Successors cần đẩy về tương lai

    anchors.forEach(anchor => {
      const anchorCode = anchor.extendedProps.code;
      const anchorEnd = new Date(anchor.end);
      if (!anchorCode) return;

      allEvents.forEach(e => {
        if (String(e.id).endsWith('-cleaning') || anchorIds.has(String(e.id))) return;
        if (isPredecessorPart(e.extendedProps.predecessor_code, anchorCode, allEvents)) {
          const readyAt = isOnlinePackEvents(anchor, e) ? new Date(anchor.start) : anchorEnd;
          if (new Date(e.start) < readyAt) {
            forwardViolationIds.add(String(e.id));
          }
        }
      });
    });

    // ==================================================================
    // BƯỚC 1B: Tìm predecessor bị lỗi đen (anchor bắt đầu trước predecessor kết thúc)
    // → Kéo predecessor về quá khứ (BACKWARD CASCADE)
    // ==================================================================
    const backwardViolationIds = new Set(); // Predecessors cần kéo về quá khứ

    anchors.forEach(anchor => {
      const anchorStart = new Date(anchor.start);
      const predCode = anchor.extendedProps.predecessor_code;
      if (!predCode) return;

      predecessorEvents(predCode, allEvents).forEach(predEv => {
        if (new Date(isOnlinePackEvents(predEv, anchor) ? predEv.start : predEv.end) > anchorStart) {
          backwardViolationIds.add(String(predEv.id));
        }
      });
    });

    const violationIds = forwardViolationIds; // Dùng cho forward cascade phía dưới

    if (forwardViolationIds.size === 0 && backwardViolationIds.size === 0) {
      Swal.fire("Thông báo", "Không tìm thấy lỗi đen cần xử lý. Các công đoạn kế tiếp đã bắt đầu sau khi các sự kiện được chọn kết thúc.", "info");
      return;
    }

    // ==================================================================
    // BƯỚC 1C: Xử lý BACKWARD CASCADE nếu có
    // Kéo predecessor về sớm hơn để kết thúc trước khi anchor bắt đầu
    // ==================================================================
    if (backwardViolationIds.size > 0) {
      const buildBackwardChain = (startId) => {
        const chain = [];
        const visited = new Set();
        let queue = [startId];
        while (queue.length > 0) {
          const currentId = queue.shift();
          if (visited.has(currentId) || anchorIds.has(currentId)) continue;
          visited.add(currentId);
          const ev = allEvents.find(e => String(e.id) === currentId && !String(e.id).endsWith('-cleaning'));
          if (!ev) continue;
          chain.push(ev);
          // Đệ quy: tìm predecessor của predecessor
          const pCode = ev.extendedProps.predecessor_code;
          predecessorEvents(pCode, allEvents)
            .filter(e => !anchorIds.has(String(e.id)) && !visited.has(String(e.id)))
            .forEach(pEv => queue.push(String(pEv.id)));
        }
        // Sắp xếp theo stage_code GIẢM DẦN để xử lý từ gần anchor nhất ra ngoài
        return chain.sort((a, b) => (b.extendedProps.stage_code || 0) - (a.extendedProps.stage_code || 0));
      };

      const backwardChain = new Map();
      backwardViolationIds.forEach(vid => {
        buildBackwardChain(vid).forEach(ev => backwardChain.set(String(ev.id), ev));
      });

      const backwardSorted = [...backwardChain.values()]
        .sort((a, b) => (b.extendedProps.stage_code || 0) - (a.extendedProps.stage_code || 0));

      backwardSorted.forEach(ev => {
        const evId = String(ev.id);
        const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));

        // Xác định thời điểm cần kết thúc: trước khi successor của ev bắt đầu
        // Successor là anchor (hoặc ev trong backwardViolationIds có successor là anchor)
        let latestEnd = null;
        const myCode = ev.extendedProps.code;
        if (myCode) {
          // Tìm successor của ev (event có predecessor_code = myCode)
          const successorEv = allEvents.find(e =>
            isPredecessorPart(e.extendedProps.predecessor_code, myCode, allEvents) &&
            !String(e.id).endsWith('-cleaning')
          );
          if (successorEv) {
            // latestEnd = thời điểm successor bắt đầu (đã có anchor lock)
            latestEnd = updatedTimesById[String(successorEv.id)]?.start || new Date(successorEv.start);
            // ĐGSC Online: chỉ cần bắt đầu không muộn hơn ĐGTC → được kết thúc muộn hơn đúng bằng thời lượng của mình
            if (isOnlinePackEvents(ev, successorEv)) {
              latestEnd = new Date(latestEnd.getTime() + (new Date(ev.end).getTime() - new Date(ev.start).getTime()));
            }
          }
        }

        if (!latestEnd) return;

        // Kiểm tra nếu đã hợp lệ → giữ nguyên
        const currentEnd = updatedTimesById[evId]?.end || new Date(ev.end);
        if (currentEnd <= latestEnd) {
          updatedTimesById[evId] = {
            start: updatedTimesById[evId]?.start || new Date(ev.start),
            end: currentEnd
          };
          if (cleaningEv) {
            const cId = String(cleaningEv.id);
            if (!updatedTimesById[cId]) updatedTimesById[cId] = { start: new Date(cleaningEv.start), end: new Date(cleaningEv.end) };
          }
          return;
        }

        const duration = new Date(ev.end).getTime() - new Date(ev.start).getTime();
        const resourceId = ev.getResources()[0]?.id;

        // Bỏ qua các backward chain events chưa xử lý
        const backwardChainIds = [...backwardChain.keys()];
        const unprocessedBackward = backwardChainIds.filter(id =>
          id !== evId && !updatedTimesById[id]
        );
        const ignoreBackIds = [...anchorIds, ...unprocessedBackward, evId, cleaningEv ? String(cleaningEv.id) : null].filter(Boolean);

        // Tính cleaning duration nếu có (cleaning phải đặt SAU main event)
        const cleaningDur = cleaningEv
          ? (new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime())
          : 0;

        // Tìm slot KẾT THÚC TRƯỚC (latestEnd - cleaningDur) để vừa main + cleaning
        const adjustedLatestEnd = new Date(latestEnd.getTime() - cleaningDur);
        const newSlot = findPreviousAvailableSlot(resourceId, duration, adjustedLatestEnd, allEvents, offRanges, ignoreBackIds, updatedTimesById);

        updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
        updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId, clearWarnings: true });

        if (cleaningEv) {
          // Cleaning event đặt SAU sự kiện chính
          const cId = String(cleaningEv.id);
          const cStart = newSlot.end;
          const cEnd = new Date(cStart.getTime() + cleaningDur);
          updatedTimesById[cId] = { start: cStart, end: cEnd };
          updates.push({ id: cId, start: cStart, end: cEnd, resourceId, clearWarnings: true });
        }
      });

      // Nếu chỉ có backward violations → kết thúc ở đây
      if (forwardViolationIds.size === 0) {
        if (updates.length > 0) {
          let newPending = [...pendingChanges];
          calendarApi.batchRendering(() => {

            // Build a map of all events combining DOM events and new updates for color evaluation
            const eventMap = {};
            calendarApi.getEvents().forEach(e => {
              if (e.extendedProps?.code) {
                eventMap[e.extendedProps.code] = { start: e.start, end: e.end, resourceId: e.getResources?.()[0]?.id, quarantine_time_limit_hour: e.extendedProps.quarantine_time_limit_hour };
              }
            });
            updates.forEach(u => {
              const ev = calendarApi.getEventById(u.id);
              if (ev && ev.extendedProps?.code) {
                eventMap[ev.extendedProps.code] = { start: u.start, end: u.end, resourceId: u.resourceId ?? ev.getResources?.()[0]?.id, quarantine_time_limit_hour: ev.extendedProps.quarantine_time_limit_hour };
              }
            });

            updates.forEach(u => {
              const ev = calendarApi.getEventById(u.id);
              if (ev) {
                if (u.start && u.end) ev.setDates(u.start, u.end);
                if (u.clearWarnings) {
                  ev.setExtendedProp('warning_text', '');
                  ev.setExtendedProp('violation_colors', []);
                }
              }
              if (u.start && u.end && ev) {
                const changeObj = {
                  id: u.id, start: u.start, end: u.end,
                  resourceId: u.resourceId || (ev.getResources && ev.getResources().length ? ev.getResources()[0]?.id : (ev.extendedProps?.resourceId || ev._def?.resourceIds?.[0] || ev.resourceId)),
                  title: ev.title, submit: ev.extendedProps?.submit, C_end: ev.extendedProps?.C_end || false
                };
                const existIdx = newPending.findIndex(p => String(p.id) === String(u.id));
                if (existIdx >= 0) newPending[existIdx] = { ...newPending[existIdx], ...changeObj };
                else newPending.push(changeObj);
              }
            });
          });
          setPendingChanges(newPending);
          Swal.fire("Thành công", `Đã điều chỉnh ${updates.filter(u => u.start).length} sự kiện.`, "success");
        } else {
          Swal.fire("Thông báo", "Không có sự kiện nào cần điều chỉnh.", "info");
        }
        return;
      }
    }


    // ==================================================================
    // BƯỚC 2: Xây dựng chuỗi cascade từ violation event trở đi
    // Chỉ đi theo liên kết predecessor_code trực tiếp, không lấy toàn bộ plan_master_id
    // ==================================================================
    const buildChain = (startId) => {
      const chain = [];
      const visited = new Set();
      let queue = [startId];

      while (queue.length > 0) {
        const currentId = queue.shift();
        if (visited.has(currentId) || anchorIds.has(currentId)) continue;
        visited.add(currentId);

        const ev = allEvents.find(e => String(e.id) === currentId && !String(e.id).endsWith('-cleaning'));
        if (!ev) continue;

        chain.push(ev);

        // Tìm sự kiện tiếp theo có predecessor_code = code của ev này
        const myCode = ev.extendedProps.code;
        if (myCode) {
          allEvents.forEach(e => {
            if (
              isPredecessorPart(e.extendedProps.predecessor_code, myCode, allEvents) &&
              !String(e.id).endsWith('-cleaning') &&
              !anchorIds.has(String(e.id)) &&
              !visited.has(String(e.id))
            ) {
              queue.push(String(e.id));
            }
          });
        }
      }

      return chain.sort((a, b) => (a.extendedProps.stage_code || 0) - (b.extendedProps.stage_code || 0));
    };

    const allViolationChain = new Map();
    violationIds.forEach(vid => {
      buildChain(vid).forEach(ev => allViolationChain.set(String(ev.id), ev));
    });

    if (allViolationChain.size === 0) {
      Swal.fire("Thông báo", "Không tìm thấy sự kiện nào cần điều chỉnh.", "info");
      return;
    }

    const sortedChain = [...allViolationChain.values()]
      .sort((a, b) => (a.extendedProps.stage_code || 0) - (b.extendedProps.stage_code || 0));

    const chainIds = new Set(sortedChain.map(e => String(e.id)));

    // ==================================================================
    // BƯỚC 3: Forward cascade - đẩy từng sự kiện vi phạm về phía tương lai
    // ==================================================================
    sortedChain.forEach(ev => {
      const evId = String(ev.id);
      const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));

      const predCode = ev.extendedProps.predecessor_code;
      let earliestStart = null;

      // Công đoạn trước tách song song (PC1, PC2): chờ lần xong muộn nhất
      predecessorEvents(predCode, allEvents).forEach(predEv => {
        let ready;
        if (isOnlinePackEvents(predEv, ev)) {
          // ĐGSC Online → ĐGTC bắt đầu cùng ĐGSC
          ready = updatedTimesById[String(predEv.id)]?.start || new Date(predEv.start);
        } else {
          const predId = String(predEv.id);
          ready = updatedTimesById[predId]?.end || new Date(predEv.end);

          const predCleaningId = predId.replace('-main', '-cleaning');
          if (updatedTimesById[predCleaningId]) {
            ready = updatedTimesById[predCleaningId].end;
          } else {
            const predCleaning = allEvents.find(e => String(e.id) === predCleaningId);
            if (predCleaning) ready = new Date(predCleaning.end);
          }
        }
        if (!earliestStart || ready > earliestStart) earliestStart = ready;
      });

      const currentStart = updatedTimesById[evId]?.start || new Date(ev.start);
      if (!earliestStart || currentStart >= earliestStart) {
        // Đã hợp lệ → giữ nguyên
        updatedTimesById[evId] = { start: currentStart, end: updatedTimesById[evId]?.end || new Date(ev.end) };
        if (cleaningEv) {
          const cId = String(cleaningEv.id);
          if (!updatedTimesById[cId]) updatedTimesById[cId] = { start: new Date(cleaningEv.start), end: new Date(cleaningEv.end) };
        }
        return;
      }

      const duration = new Date(ev.end).getTime() - new Date(ev.start).getTime();
      const resourceId = ev.getResources()[0]?.id;

      // Chỉ bỏ qua các chain events CHƯA được xử lý
      // (events đã xử lý có trong updatedTimesById và sẽ được tôn trọng qua tham số đó)
      const unprocessedChainIds = [...chainIds].filter(id =>
        id !== evId &&
        !updatedTimesById[id] &&
        !(cleaningEv && String(cleaningEv.id) === id)
      );
      const unprocessedCleaningIds = unprocessedChainIds
        .map(id => id.replace('-main', '-cleaning'))
        .filter(cid => !updatedTimesById[cid]);

      const ignoreIds = [
        ...anchorIds,
        ...unprocessedChainIds,
        ...unprocessedCleaningIds,
        evId,
        cleaningEv ? String(cleaningEv.id) : null
      ].filter(Boolean);

      const newSlot = findNextAvailableSlot(resourceId, duration, earliestStart, allEvents, offRanges, ignoreIds, updatedTimesById);

      updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
      updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId, clearWarnings: true });

      if (cleaningEv) {
        const cId = String(cleaningEv.id);
        const cDur = new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime();
        const cStart = newSlot.end;
        const cEnd = new Date(cStart.getTime() + cDur);
        updatedTimesById[cId] = { start: cStart, end: cEnd };
        updates.push({ id: cId, start: cStart, end: cEnd, resourceId, clearWarnings: true });
      }
    });

    if (updates.length > 0) {
      let newPending = [...pendingChanges];
      calendarApi.batchRendering(() => {

        // Build a map of all events combining DOM events and new updates for color evaluation
        const eventMap = {};
        calendarApi.getEvents().forEach(e => {
          if (e.extendedProps?.code) {
            eventMap[e.extendedProps.code] = { start: e.start, end: e.end, resourceId: e.getResources?.()[0]?.id, quarantine_time_limit_hour: e.extendedProps.quarantine_time_limit_hour };
          }
        });
        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev && ev.extendedProps?.code) {
            eventMap[ev.extendedProps.code] = { start: u.start, end: u.end, resourceId: u.resourceId ?? ev.getResources?.()[0]?.id, quarantine_time_limit_hour: ev.extendedProps.quarantine_time_limit_hour };
          }
        });

        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev) {
            if (u.start && u.end) ev.setDates(u.start, u.end);
            if (u.clearWarnings) {
              const fullPlanInfo = { ...ev.extendedProps, start: u.start, end: u.end };
              const newColors = calculateFrontendColors(fullPlanInfo, eventMap);
              ev.setExtendedProp('warning_text', '');
              ev.setExtendedProp('violation_colors', newColors.violation_colors);
              ev.setProp('backgroundColor', newColors.backgroundColor);
              ev.setProp('textColor', newColors.textColor);
            }
          }
          if (u.start && u.end && ev) {
            const changeObj = {
              id: u.id,
              start: u.start,
              end: u.end,
              resourceId: u.resourceId || (ev.getResources && ev.getResources().length ? ev.getResources()[0]?.id : (ev.extendedProps?.resourceId || ev._def?.resourceIds?.[0] || ev.resourceId)),
              title: ev.title,
              submit: ev.extendedProps?.submit,
              C_end: ev.extendedProps?.C_end || false
            };
            const existIdx = newPending.findIndex(p => String(p.id) === String(u.id));
            if (existIdx >= 0) newPending[existIdx] = { ...newPending[existIdx], ...changeObj };
            else newPending.push(changeObj);
          }
        });
      });
      setPendingChanges(newPending);
      Swal.fire("Thành công", `Đã điều chỉnh ${updates.filter(u => u.start).length} sự kiện.`, "success");
    } else {
      Swal.fire("Thông báo", "Không có sự kiện nào cần điều chỉnh.", "info");
    }
  };



  // ==========================================================================
  // LỊCH SỬ TỊNH TUYẾN THEO XÁC NHẬN HOÀN THÀNH (RIGHT CLICK)
  // ==========================================================================
  const handleShowRerouteLog = async (targetEvent) => {
    if (!targetEvent) return;

    // id dạng "12-main", "12,13-main", "12-cleaning-theory"...
    const ids = String(targetEvent.id).split('-')[0].split(',').map(s => s.trim()).filter(Boolean);
    if (ids.length === 0) return;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (v) => {
      if (!v) return '';
      const d = new Date(String(v).replace(' ', 'T'));
      if (isNaN(d)) return esc(v);
      const p = (n) => String(n).padStart(2, '0');
      return `${p(d.getHours())}:${p(d.getMinutes())} ${p(d.getDate())}/${p(d.getMonth() + 1)}`;
    };

    let logs = [];
    let canUndo = false;
    try {
      const { data } = await axios.post('/Schedual/rerouteLog', { ids });
      logs = data.logs || [];
      canUndo = !!data.can_undo;
    } catch (err) {
      Swal.fire('Lỗi', 'Không tải được lịch sử tịnh tuyến.', 'error');
      return;
    }

    if (logs.length === 0) {
      Swal.fire('Lịch sử tịnh tuyến', 'Lô này chưa từng bị tịnh tuyến và chưa gây tịnh tuyến cho lô nào.', 'info');
      return;
    }

    // Gom theo lần chạy
    const runs = [];
    const byRun = {};
    logs.forEach(l => {
      if (!byRun[l.run_code]) {
        byRun[l.run_code] = { run_code: l.run_code, created_at: l.created_at, created_by: l.created_by, source_title: l.source_title, source_delta_minutes: l.source_delta_minutes, undone_at: l.undone_at, rows: [] };
        runs.push(byRun[l.run_code]);
      }
      byRun[l.run_code].rows.push(l);
    });

    // Dòng của chính lô gốc: giờ bắt đầu không đổi = chỉ dời vệ sinh (nút ✓ Xác nhận sản xuất);
    // đổi giờ bắt đầu = lô quá giờ chưa Nhận phòng bị lệnh quét tự động dời tới giờ quét
    const isSourceRow = (r) => String(r.stage_plan_id) === String(r.source_stage_plan_id) && r.old_start === r.new_start;
    const isOverdueRow = (r) => String(r.stage_plan_id) === String(r.source_stage_plan_id) && r.old_start !== r.new_start;

    const html = runs.map(run => {
      const delta = Number(run.source_delta_minutes) || 0;
      // Lệnh quét tự động (người sửa 'Tự động (quét lô quá giờ)' = RerouteOverdueBatches::ACTOR) mà lô gốc không bị dời
      // = phòng chưa Trả phòng quá giờ dự kiến, chỉ đẩy các lô sau
      const auto = String(run.created_by || '').startsWith('Tự động (quét');
      const action = run.rows.some(isOverdueRow) ? 'quá giờ chưa Nhận phòng, tự động dời'
        : delta === 0 && !run.rows.some(isSourceRow) ? 'đang giữ phòng, đẩy lô đè lên khoảng giữ phòng,'
        : auto ? 'chưa Trả phòng quá giờ dự kiến, tự động đẩy lô sau'
        : run.rows.some(isSourceRow) ? 'xác nhận sản xuất' : 'hoàn thành';
      const header = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding:6px 8px;background:#f1f5f9;border-radius:4px">
          <div>
            <b>${esc(run.source_title)}</b> ${action} ${delta < 0 ? 'sớm' : 'trễ'} <b>${Math.abs(delta)} phút</b>
            <span style="color:#64748b"> · ${fmt(run.created_at)} · ${esc(run.created_by)}</span>
            ${run.undone_at ? '<span style="color:#b91c1c"> · Đã hoàn tác</span>' : ''}
          </div>
          ${(run.undone_at || !canUndo) ? '' : `<button type="button" class="reroute-undo-btn" data-run="${esc(run.run_code)}" style="border:1px solid #b91c1c;color:#b91c1c;background:white;border-radius:4px;padding:2px 8px;cursor:pointer">Hoàn tác</button>`}
        </div>`;
      const rows = run.rows.map(r => `
        <tr>
          <td style="padding:3px 6px">${esc(r.target_title)}</td>
          <td style="padding:3px 6px">${esc(r.room_code)}</td>
          <td style="padding:3px 6px;white-space:nowrap">${isSourceRow(r)
            ? `VS ${fmt(r.old_start_clearning)} → ${fmt(r.new_start_clearning)}`
            : `${fmt(r.old_start)} → ${fmt(r.new_start)}`}</td>
          <td style="padding:3px 6px;text-align:right;color:${Number(r.shift_minutes) < 0 ? '#15803d' : '#b91c1c'}">${Number(r.shift_minutes) > 0 ? '+' : ''}${esc(r.shift_minutes)}'</td>
          <td style="padding:3px 6px">${esc(r.reason)}</td>
        </tr>`).join('');
      return `${header}
        <table style="width:100%;font-size:12px;border-collapse:collapse;margin-top:4px">
          <thead><tr style="text-align:left;border-bottom:1px solid #e2e8f0">
            <th style="padding:3px 6px">Lô bị dịch</th><th style="padding:3px 6px">Phòng</th>
            <th style="padding:3px 6px">Bắt đầu cũ → mới</th><th style="padding:3px 6px">Phút</th><th style="padding:3px 6px">Lý do</th>
          </tr></thead>
          <tbody>${rows}</tbody>
        </table>`;
    }).join('');

    Swal.fire({
      title: 'Lịch sử tịnh tuyến',
      html: `<div style="text-align:left;max-height:60vh;overflow:auto">${html}</div>`,
      width: 900,
      confirmButtonText: 'Đóng',
      didOpen: (popup) => {
        popup.querySelectorAll('.reroute-undo-btn').forEach(btn => {
          btn.addEventListener('click', async () => {
            const runCode = btn.getAttribute('data-run');
            const confirm = await Swal.fire({
              title: 'Hoàn tác lần tịnh tuyến này?',
              text: 'Các lô chưa chạy và chưa bị đổi lịch lần nữa sẽ trở về giờ cũ.',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Hoàn tác',
              cancelButtonText: 'Hủy',
              confirmButtonColor: '#b91c1c',
            });
            if (!confirm.isConfirmed) return;
            try {
              const { data } = await axios.put('/Schedual/rerouteUndo', { run_code: runCode });
              await Swal.fire('Đã hoàn tác', `Khôi phục ${data.restored} lô. Bỏ qua ${data.skipped} lô đã chạy hoặc đã bị đổi lịch.`, 'success');
              handleViewChange();
            } catch (err) {
              Swal.fire('Lỗi', err?.response?.data?.message || 'Hoàn tác thất bại.', 'error');
            }
          });
        });
      },
    });
  };

  // ==========================================================================
  // SUA LOI CHONG CHAT SU KIEN
  // ==========================================================================

  // ==========================================================================
  // SỬA LỖI CHỒNG CHẤT NHÓM SỰ KIỆN (RIGHT CLICK)
  // ==========================================================================
  const handleFixOverlaps = async (clickedEvent) => {
    let targetEvents = selectedEvents.length > 0 ?
      selectedEvents.map(e => allEvents.find(ev => String(ev.id) === String(e.id))).filter(Boolean) :
      [clickedEvent];

    if (targetEvents.length === 0) return;

    Swal.fire({
      title: "Đang xử lý...",
      html: "Vui lòng đợi trong khi hệ thống sửa chồng chất.",
      allowOutsideClick: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading()
    });
    await new Promise(resolve => setTimeout(resolve, 50));

    const calendarApi = calendarRef.current.getApi();
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));

    let groups = {};
    targetEvents.forEach(ev => {
      if (String(ev.id).endsWith('-cleaning')) return;
      const resId = ev.getResources()[0]?.id || ev.extendedProps?.resourceId;
      const campaign = ev.extendedProps?.campaign_code || '';
      const productName = ev.extendedProps?.product_name || ev.title || '';
      const key = `${resId}_${campaign}_${productName}`;
      if (!groups[key]) groups[key] = { resId, campaign, productName, events: [] };
      groups[key].events.push(ev);
    });

    let updates = [];
    let updatedTimesById = {};

    const offRanges = offDays.map(d => {
      const start = new Date(`${d}T06:00:00`);
      const end = new Date(start.getTime() + 24 * 60 * 60 * 1000);
      return { start, end };
    }).sort((a, b) => a.start - b.start);

    // Xử lý từng phòng riêng biệt
    const resGroups = {};
    Object.values(groups).forEach(g => {
      if (!resGroups[g.resId]) resGroups[g.resId] = [];
      resGroups[g.resId].push(g);
    });

    Object.keys(resGroups).forEach(resId => {
      let roomGroups = resGroups[resId];

      // Sắp xếp các nhóm trong phòng: 
      // Uu tiên các sp cùng mã chiến dịch trước, nếu không thì theo tên, tiếp theo là theo thức tự. ở các nhóm thì nhóm nào có 1 sp bắt đầu trước thì sắp trước
      roomGroups.forEach(g => {
        g.earliestStart = Math.min(...g.events.map(e => new Date(e.start).getTime()));
      });

      roomGroups.sort((a, b) => {
        if (a.campaign && !b.campaign) return -1;
        if (!a.campaign && b.campaign) return 1;
        if (a.campaign && b.campaign && a.campaign !== b.campaign) return a.campaign.localeCompare(b.campaign);
        if (a.productName !== b.productName) return a.productName.localeCompare(b.productName);
        return a.earliestStart - b.earliestStart;
      });

      roomGroups.forEach(group => {
        group.events.sort((a, b) => new Date(a.start) - new Date(b.start));

        let currentEarliestStart = new Date(group.events[0].start);

        group.events.forEach((ev) => {
          const evId = String(ev.id);
          const duration = new Date(ev.end).getTime() - new Date(ev.start).getTime();

          const ignoreIds = allEvents.map(e => String(e.id)).filter(id => !updatedTimesById[id]);
          const newSlot = findNextAvailableSlot(group.resId, duration, currentEarliestStart, allEvents, offRanges, ignoreIds, updatedTimesById);

          updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
          updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId: group.resId, clearWarnings: true });

          let currentEnd = newSlot.end;
          const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));
          if (cleaningEv) {
            const cId = String(cleaningEv.id);
            const cDur = new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime();
            const cStart = currentEnd;
            const cleanSlot = findNextAvailableSlot(group.resId, cDur, cStart, allEvents, offRanges, ignoreIds, updatedTimesById);
            updatedTimesById[cId] = { start: cleanSlot.start, end: cleanSlot.end };
            updates.push({ id: cId, start: cleanSlot.start, end: cleanSlot.end, resourceId: group.resId, clearWarnings: true });
            currentEnd = cleanSlot.end;
          }

          currentEarliestStart = currentEnd;
        });
      });
    });

    // Ripple shift cho các event unselected bị đè
    let pushQueue = [];
    allEvents.forEach(ev => {
      const evId = String(ev.id);
      if (updatedTimesById[evId] || evId.endsWith('-cleaning')) return;
      const resId = ev.getResources()[0]?.id || ev.extendedProps?.resourceId;
      const start = new Date(ev.start);
      const end = new Date(ev.end);

      for (const [updId, updTimes] of Object.entries(updatedTimesById)) {
        const updEv = allEvents.find(e => String(e.id) === updId);
        if (updEv && (updEv.getResources()[0]?.id || updEv.extendedProps?.resourceId) === resId) {
          if (start < updTimes.end && end > updTimes.start) {
            pushQueue.push(ev);
            break;
          }
        }
      }
    });

    pushQueue.sort((a, b) => new Date(a.start) - new Date(b.start));

    while (pushQueue.length > 0) {
      const ev = pushQueue.shift();
      const evId = String(ev.id);
      if (updatedTimesById[evId]) continue;

      const resId = ev.getResources()[0]?.id || ev.extendedProps?.resourceId;
      const duration = new Date(ev.end).getTime() - new Date(ev.start).getTime();

      let ignoreIds = allEvents.map(e => String(e.id)).filter(id => !updatedTimesById[id]);
      const earliestStart = new Date(ev.start);
      const newSlot = findNextAvailableSlot(resId, duration, earliestStart, allEvents, offRanges, ignoreIds, updatedTimesById);

      updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
      updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId: resId, clearWarnings: true });

      const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));
      if (cleaningEv) {
        const cId = String(cleaningEv.id);
        const cDur = new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime();
        const cleanSlot = findNextAvailableSlot(resId, cDur, newSlot.end, allEvents, offRanges, ignoreIds, updatedTimesById);
        updatedTimesById[cId] = { start: cleanSlot.start, end: cleanSlot.end };
        updates.push({ id: cId, start: cleanSlot.start, end: cleanSlot.end, resourceId: resId, clearWarnings: true });
      }

      allEvents.forEach(otherEv => {
        const otherId = String(otherEv.id);
        if (updatedTimesById[otherId] || otherId.endsWith('-cleaning')) return;
        const otherResId = otherEv.getResources()[0]?.id || otherEv.extendedProps?.resourceId;
        if (otherResId !== resId) return;

        const oStart = new Date(otherEv.start);
        const oEnd = new Date(otherEv.end);

        if (oStart < newSlot.end && oEnd > newSlot.start) {
          if (!pushQueue.find(e => String(e.id) === otherId)) {
            pushQueue.push(otherEv);
          }
        }
      });

      pushQueue.sort((a, b) => new Date(a.start) - new Date(b.start));
    }

    if (updates.length > 0) {
      let newPending = [...pendingChanges];
      calendarApi.batchRendering(() => {

        // Build a map of all events combining DOM events and new updates for color evaluation
        const eventMap = {};
        calendarApi.getEvents().forEach(e => {
          if (e.extendedProps?.code) {
            eventMap[e.extendedProps.code] = { start: e.start, end: e.end, resourceId: e.getResources?.()[0]?.id, quarantine_time_limit_hour: e.extendedProps.quarantine_time_limit_hour };
          }
        });
        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev && ev.extendedProps?.code) {
            eventMap[ev.extendedProps.code] = { start: u.start, end: u.end, resourceId: u.resourceId ?? ev.getResources?.()[0]?.id, quarantine_time_limit_hour: ev.extendedProps.quarantine_time_limit_hour };
          }
        });

        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev) {
            if (u.start && u.end) ev.setDates(u.start, u.end);
            ev.setExtendedProp('violation_colors', []);
            const resource = ev.getResources()[0];
            if (resource && String(resource.id) !== String(u.resourceId)) {
              ev.setResources([u.resourceId]);
            }
          }
          const existingIdx = newPending.findIndex(p => p.id === u.id);
          if (existingIdx > -1) newPending[existingIdx] = u;
          else newPending.push(u);
        });
      });
      setPendingChanges(newPending);

      axios.post('/Schedual/updateBatchEvents', { updates })
        .then(res => {
          Swal.fire({ icon: 'success', title: 'Đã dồn lịch thành công', timer: 1500, showConfirmButton: false });
          setPendingChanges([]);
          handleViewChange();
        })
        .catch(err => {
          Swal.fire({ icon: 'error', title: 'Lỗi', text: 'Có lỗi xảy ra khi lưu.' });
          console.error(err);
        });
    } else {
      Swal.fire({ icon: 'info', title: 'Không có sự kiện nào bị dời', timer: 1500, showConfirmButton: false });
    }
  };


  // ==========================================================================
  // TỐI ƯU HOÁ & LẤP ĐẦY KHOẢNG TRỐNG (THEO PHA CHẾ)
  // Kết hợp sửa lỗi chồng lấn, sửa lỗi đen và dồn lịch
  // ==========================================================================
  // ==========================================================================
  // TỐI ƯU HOÁ & LẤP ĐẦY KHOẢNG TRỐNG (THEO PHA CHẾ)
  // Kết hợp sửa lỗi chồng lấn, sửa lỗi đen và dồn lịch
  // ==========================================================================

  // Khối sản xuất (không tính vệ sinh) đang hiện có cùng code: lô chính + lô chia thị trường chung code ĐGSC
  const eventsOfCode = (code) => (calendarRef.current?.getApi()?.getEvents() ?? [])
    .filter(e => String(e.extendedProps?.code) === String(code) && !e.extendedProps?.is_clearning && e.start);
  const firstPrimaryStart = (code) => eventsOfCode(code).reduce((min, e) => (!min || e.start < min ? e.start : min), null);

  const calculateFrontendColors = (plan, allEventsMap) => {
    let violation_colors = [];
    let textColor = '#fefefee2';
    let color_event = '#eb0cb3ff'; // default

    if (plan.finished == 1) {
      return { backgroundColor: '#002af9ff', textColor: '#fefefee2', violation_colors: [] };
    }

    if (plan.stage_code <= 7 || plan.stage_code == 10 || plan.stage_code == PRINT_STAGE) {
      color_event = '#4CAF50';
    } else if (plan.stage_code == 8) {
      color_event = '#003A4F';
      if (plan.code) {
        if (plan.code.endsWith('HC')) color_event = '#9a1b72ff';
        else if (plan.code.endsWith('TI')) color_event = '#830cbfff';
      }
    }

    if (plan.is_val == 1) {
      color_event = '#40E0D0';
    }

    if (plan.clearning_validation == 1) {
      color_event = '#e4e405e2';
      textColor = '#fb0101e2';
      violation_colors.push('#e4e405e2');
    }

    if (plan.quarantine_total === 0 && plan.stage_code > 3 && plan.stage_code < 7 && plan.accept_quarantine == 0) {
      if (plan.predecessor_code && allEventsMap[plan.predecessor_code]) {
        let prev = allEventsMap[plan.predecessor_code];
        if (plan.start && prev.end) {
          let diffMinutes = dayjs(plan.start).diff(dayjs(prev.end), 'minute');
          let limitMinutes = (prev.quarantine_time_limit_hour || 0) * 60;
          if (limitMinutes > 0 && diffMinutes > limitMinutes) {
            color_event = '#bda124ff';
            textColor = '#ffffff';
            violation_colors.push('#bda124ff');
          }
        }
      }
    }

    let plan_start = plan.start;
    let plan_end = plan.end;

    if (plan.predecessor_code && allEventsMap[plan.predecessor_code]) {
      let pre = { ...allEventsMap[plan.predecessor_code], end: parallelPredecessorEnd(plan.predecessor_code, allEventsMap) };
      // ĐGSC Online → ĐGTC song song: chỉ lỗi khi ĐGTC bắt đầu trước ĐGSC
      // ĐGSC Offline → ĐGTC: lỗi khi ĐGTC bắt đầu trước khi ĐGSC xong
      const packPair = Number(plan.stage_code) === 10 && /_7$/.test(String(plan.predecessor_code));
      const onlinePack = packPair && onlineRoomSet.has(String(pre.resourceId));
      if (onlinePack ? dayjs(plan_start).isBefore(dayjs(pre.start))
        : packPair ? dayjs(plan_start).isBefore(dayjs(pre.end))
        : (dayjs(plan_start).isBefore(dayjs(pre.end)) && dayjs(plan_end).isBefore(dayjs(pre.end)))) {
        color_event = '#4d4b4bff';
        textColor = '#ffffff';
        violation_colors.push('#4d4b4bff');
      }
    }

    if (plan.nextcessor_code && allEventsMap[plan.nextcessor_code]) {
      let next = allEventsMap[plan.nextcessor_code];
      // Lô chia thị trường chung một dòng in và chung code ĐGSC: so với ĐGSC sớm nhất của nhóm
      if (Number(plan.stage_code) === PRINT_STAGE) next = { ...next, start: firstPrimaryStart(plan.nextcessor_code) ?? next.start };
      // In Bao Bì phải XONG trước khi ĐGSC bắt đầu
      if (dayjs(plan_end).isAfter(dayjs(next.start)) && (Number(plan.stage_code) === PRINT_STAGE || dayjs(plan_start).isAfter(dayjs(next.start)))) {
        color_event = '#4d4b4bff';
        textColor = '#ffffff';
        violation_colors.push('#4d4b4bff');
      }
    }

    // ĐGSC bắt đầu trước khi In Bao Bì của lô xong (ĐGSC không trỏ predecessor về dòng in; lô chia dùng chung dòng in)
    if (Number(plan.stage_code) === 7) {
      const print = eventsOfCode(String(plan.code ?? '').replace(/_7$/, '_11'))[0];
      if (print?.end && dayjs(print.end).isAfter(dayjs(plan_start))) {
        color_event = '#4d4b4bff';
        textColor = '#ffffff';
        violation_colors.push('#4d4b4bff');
      }
    }

    const criticalChecks = [
      [1, 3, 'after_weigth_date', '>'],
      [1, 3, 'allow_weight_before_date', '>'],
      [1, 3, 'expired_material_date', '<'],
      [7, 7, 'expired_packing_date', '<'],
      [3, 3, 'preperation_before_date', '<'],
      [4, 4, 'blending_before_date', '<'],
      [6, 6, 'coating_before_date', '<'],
      [7, 7, 'parkaging_before_date', '<'],
      [7, 7, 'after_parkaging_date', '>']
    ];

    // ĐGTC (10) dùng chung các mốc BB của đóng gói (7)
    // In Bao Bì (11) cũng vậy, trừ hạn "Phải ĐG trước ngày"
    const checkStage = [10, PRINT_STAGE].includes(Number(plan.stage_code)) ? 7 : plan.stage_code;
    criticalChecks.forEach(([from, to, field, operator]) => {
      if (field === 'parkaging_before_date' && Number(plan.stage_code) === PRINT_STAGE) return;
      if (checkStage >= from && checkStage <= to && plan[field]) {
        let left = dayjs(plan[field]).startOf('day');
        let right = dayjs(plan.start).startOf('day');
        let matched = false;
        if (operator === '<') matched = left.isBefore(right);
        else if (operator === '>') matched = left.isAfter(right);

        if (matched) {
          color_event = '#920000ff';
          textColor = '#ffffff';
          violation_colors.push('#920000ff');
        }
      }
    });

    violation_colors = [...new Set(violation_colors)].filter(c => c !== color_event);

    return { backgroundColor: color_event, textColor: textColor, violation_colors: violation_colors };
  };

  const handleOptimizeSchedule = async () => {
    const confirmed = await Swal.fire({
      title: 'Tối Ưu Hóa Toàn Bộ Lịch',
      html: `
        <div style="text-align:left;font-size:14px">
          <p>Chức năng này sẽ:</p>
          <ul style="margin:8px 0;padding-left:20px">
            <li>🔒 <b>Cố định</b> các công đoạn <b>Đã hoàn thành</b> và <b>Pha Chế</b> (3 & 4)</li>
            <li>⬅️ <b>Dồn lịch lùi</b> các công đoạn trước (Cân, Cấp Phát) sát Pha Chế</li>
            <li>➡️ <b>Dồn lịch tiến</b> các công đoạn sau (Nén, Bao, Đóng gói)</li>
            <li>✨ <b>Tối ưu hóa</b>: Điền vào các khoảng trống trên phòng để lấp đầy lịch, đảm bảo không vi phạm lỗi Nguyên liệu (NL/BB) và không lỗi đen.</li>
          </ul>
          <p style="color:#e74c3c;margin-top:8px">⚠️ Thao tác này sẽ cấu trúc lại toàn bộ lịch chưa hoàn thành.</p>
        </div>
      `,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: '🚀 Chạy Tối Ưu',
      cancelButtonText: 'Hủy',
      confirmButtonColor: '#27ae60'
    });

    if (!confirmed.isConfirmed) return;

    Swal.fire({
      title: 'Đang tối ưu hóa...',
      html: 'Hệ thống đang quét và sắp xếp lại toàn bộ lịch sản xuất...',
      allowOutsideClick: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading()
    });

    await new Promise(resolve => setTimeout(resolve, 80));

    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));

    const getDurationForEvent = (ev, roomId) => {
      let q = quota.find(item => String(item.room_id) === String(roomId) && Number(item.stage_code) === Number(ev.extendedProps?.stage_code) && sameWeighIndex(item, ev.extendedProps?.stage_code, ev.extendedProps?.weigh_index) && (
        (ev.extendedProps?.process_code && String(item.process_code).startsWith(String(ev.extendedProps?.process_code))) ||
        (ev.extendedProps?.intermediate_code && String(item.intermediate_code) === String(ev.extendedProps?.intermediate_code)) ||
        (ev.extendedProps?.finished_product_code && String(item.finished_product_code) === String(ev.extendedProps?.finished_product_code))
      ));

      if (q) {
        let pTime = parseFloat(q.p_time) || 0;
        let mTime = parseFloat(q.m_time) || 0;

        let ratio = 1;
        if (ev.extendedProps?.percent_parkaging && [1, 7, PRINT_STAGE].includes(Number(ev.extendedProps?.stage_code))) {
          ratio = parseFloat(ev.extendedProps.percent_parkaging);
        }
        pTime = pTime * ratio;
        mTime = mTime * ratio;

        let isFirst = ev.extendedProps?.first_in_campaign === 1 || ev.extendedProps?.title_clearning === "VS-II";
        let durationHours = isFirst ? (pTime + mTime) : mTime;
        return durationHours * 3600000;
      }
      let currentDur = new Date(ev.end).getTime() - new Date(ev.start).getTime();
      let start = new Date(ev.start);
      let end = new Date(ev.end);
      for (let off of offRanges) {
        if (off.start < end && off.end > start) {
          let overlapStart = new Date(Math.max(start.getTime(), off.start.getTime()));
          let overlapEnd = new Date(Math.min(end.getTime(), off.end.getTime()));
          if (overlapEnd > overlapStart) {
            currentDur -= (overlapEnd.getTime() - overlapStart.getTime());
          }
        }
      }
      return currentDur;
    };

    const getAllowedRooms = (ev) => {
      let allowed = new Set();
      const currentRoomId = ev.getResources()[0]?.id || ev.extendedProps?.resourceId || ev.resourceId;
      if (currentRoomId) allowed.add(String(currentRoomId));

      let matches = quota.filter(item => Number(item.stage_code) === Number(ev.extendedProps?.stage_code) && sameWeighIndex(item, ev.extendedProps?.stage_code, ev.extendedProps?.weigh_index) && (
        (ev.extendedProps?.process_code && String(item.process_code).startsWith(String(ev.extendedProps?.process_code))) ||
        (ev.extendedProps?.intermediate_code && String(item.intermediate_code) === String(ev.extendedProps?.intermediate_code)) ||
        (ev.extendedProps?.finished_product_code && String(item.finished_product_code) === String(ev.extendedProps?.finished_product_code))
      ));
      for (let m of matches) {
        allowed.add(String(m.room_id));
      }
      return Array.from(allowed);
    };

    // Loại máy của phòng: resource lấy từ FullCalendar để field phụ nằm trong extendedProps,
    // còn state `resources` (lấy thẳng từ API) thì field nằm ở cấp gốc.
    const getRoomBlisterType = (roomId) => {
      let room = allEvents.find(e => e.getResources && String(e.getResources()[0]?.id) === String(roomId))?.getResources()[0]
        || resources.find(r => String(r.id) === String(roomId));
      return room?.extendedProps?.blister_type_code ?? room?.blister_type_code ?? null;
    };

    // blister_type_code của khuôn có thể là số, chuỗi số hoặc chuỗi JSON dạng ["1","3"]
    const moldFitsRoomType = (mold, rType) => {
      if (!rType) return true;
      let raw = mold?.blister_type_code;
      if (raw === null || raw === undefined || raw === '') return true;
      let types = [];
      if (Array.isArray(raw)) {
        types = raw;
      } else if (typeof raw === 'string' && raw.trim().startsWith('[')) {
        try { types = JSON.parse(raw); } catch (e) { types = [raw]; }
      } else {
        types = [raw];
      }
      return types.map(String).includes(String(rType));
    };

    // CĐ 5 chỉ kiểm soát khuôn ở phòng ĐH có loại máy (server trả require_mold = phòng CĐ 5 có blister_type_code)
    const getRoomRequireMold = (roomId) => {
      let room = allEvents.find(e => e.getResources && String(e.getResources()[0]?.id) === String(roomId))?.getResources()[0]
        || resources.find(r => String(r.id) === String(roomId));
      return Number(room?.extendedProps?.require_mold ?? room?.require_mold ?? 0) === 1;
    };

    // CĐ 7: khuôn ép vỉ theo TP. CĐ 5: khuôn ĐH theo BTP, chỉ ở phòng ĐH có loại máy.
    // Cả 2 công đoạn lọc khuôn theo loại máy của phòng.
    const getCompatibleMolds = (ev, roomId) => {
      let catId = ev.extendedProps?.product_caterogy_id;
      if (!catId) return [];
      const stage = Number(ev.extendedProps?.stage_code);
      let rType = getRoomBlisterType(roomId);
      if (stage === 5) {
        if (!getRoomRequireMold(roomId)) return [];
        let moldIds = intermediateProductMolds.filter(f => String(f.finished_product_category_id) === String(catId)).map(f => String(f.blister_mold_id));
        return blisterMolds.filter(m => Number(m.stage_code) === 5 && moldIds.includes(String(m.id)))
          .filter(m => moldFitsRoomType(m, rType));
      }

      let moldIds = finishedProductMolds.filter(f => String(f.finished_product_category_id) === String(catId)).map(f => String(f.blister_mold_id));
      let compatible = blisterMolds.filter(m => Number(m.stage_code ?? 7) === 7 && moldIds.includes(String(m.id)));
      return compatible.filter(m => moldFitsRoomType(m, rType));
    };

    const isMoldAvailable = (moldId, tempStart, tempEnd, evId, currentUpdates, updatedTimes) => {
      let mold = blisterMolds.find(m => String(m.id) === String(moldId));
      if (!mold) return true;
      let amount = Number(mold.amount) || 0;

      let concurrent = 0;
      for (let e of allEvents) {
        if (String(e.id) === String(evId) || String(e.id).endsWith('-cleaning')) continue;
        if (MOLD_STAGES.includes(Number(e.extendedProps?.stage_code))) {
          let eStart, eEnd;
          if (updatedTimes[e.id]) {
            eStart = new Date(updatedTimes[e.id].start);
            eEnd = new Date(updatedTimes[e.id].end);
          } else {
            eStart = new Date(e.start);
            eEnd = new Date(e.end);
          }
          let eMoldId = currentUpdates.find(u => String(u.id) === String(e.id))?.blister_mold_id || e.extendedProps?.blister_mold_id;
          if (String(eMoldId) === String(moldId)) {
            if (tempStart < eEnd && tempEnd > eStart) {
              concurrent++;
            }
          }
        }
      }
      return concurrent < amount;
    };

    const campaignRoomMap = {}; // key: campaign_code_stage_code -> roomId


    const getMaterialStartDate = (ev) => {
      let dates = [];
      if (ev.extendedProps?.after_weigth_date) dates.push(new Date(ev.extendedProps.after_weigth_date));
      if (ev.extendedProps?.allow_weight_before_date) dates.push(new Date(ev.extendedProps.allow_weight_before_date));
      if (ev.extendedProps?.after_parkaging_date) dates.push(new Date(ev.extendedProps.after_parkaging_date));
      if (dates.length === 0) return null;
      return new Date(Math.max(...dates.map(d => d.getTime())));
    };

    // Tập hợp mã của các stage 3 để xét stage 4
    const stage3AnchorCodes = new Set(
      allEvents
        .filter(e => Number(e.extendedProps?.stage_code) === 3 && !String(e.id).endsWith('-cleaning'))
        .map(a => String(a.extendedProps?.code))
        .filter(Boolean)
    );

    const hasStage3Ancestor = (ev) => {
      let code = ev.extendedProps?.predecessor_code;
      let depth = 0;
      while (code && depth++ < 20) {
        if (stage3AnchorCodes.has(String(code))) return true;
        const predEv = allEvents.find(e => String(e.extendedProps?.code) === String(code) && !String(e.id).endsWith('-cleaning'));
        if (!predEv) break;
        code = predEv.extendedProps?.predecessor_code;
      }
      return false;
    };

    // Xác định anchors: Đã hoàn thành, HOẶC Pha chế (3, 4) chưa hoàn thành
    const anchors = allEvents.filter(e => {
      if (String(e.id).endsWith('-cleaning')) return false;
      if (e.extendedProps?.finished == 1) return true;
      if (Number(e.extendedProps?.stage_code) === PRINT_STAGE) return true; // đứng yên; lưu xong server dời In BB theo ĐGSC
      if (Number(e.extendedProps?.stage_code) === 3) return true;
      if (Number(e.extendedProps?.stage_code) === 4 && !hasStage3Ancestor(e)) return true;
      return false;
    });

    const anchorIds = new Set(anchors.map(a => String(a.id)));
    const offRanges = offDays.map(d => {
      const start = new Date(`${d}T06:00:00`);
      const end = new Date(start.getTime() + 24 * 60 * 60 * 1000);
      return { start, end };
    }).sort((a, b) => a.start - b.start);

    let updates = [];
    let updatedTimesById = {};

    // Khóa các sự kiện anchor
    anchors.forEach(a => {
      updatedTimesById[String(a.id)] = { start: new Date(a.start), end: new Date(a.end) };
      const cleaningA = allEvents.find(e => String(e.id) === String(a.id).replace('-main', '-cleaning'));
      if (cleaningA) {
        updatedTimesById[String(cleaningA.id)] = { start: new Date(cleaningA.start), end: new Date(cleaningA.end) };
      }
    });

    const buildPredChain = (startId) => {
      const chain = [];
      const visited = new Set();
      let queue = [startId];
      while (queue.length > 0) {
        const cId = queue.shift();
        if (visited.has(cId) || updatedTimesById[cId]) continue; // Ngừng nếu đã bị khóa
        visited.add(cId);
        const ev = allEvents.find(e => String(e.id) === cId && !String(e.id).endsWith('-cleaning'));
        if (!ev) continue;
        chain.push(ev);
        const pCode = ev.extendedProps.predecessor_code;
        predecessorEvents(pCode, allEvents)
          .filter(e => !visited.has(String(e.id)))
          .forEach(pEv => queue.push(String(pEv.id)));
      }
      return chain.sort((a, b) => (b.extendedProps.stage_code || 0) - (a.extendedProps.stage_code || 0));
    };

    const buildSuccChain = (startId) => {
      const chain = [];
      const visited = new Set();
      let queue = [startId];
      while (queue.length > 0) {
        const cId = queue.shift();
        if (visited.has(cId) || updatedTimesById[cId]) continue; // Ngừng nếu đã bị khóa
        visited.add(cId);
        const ev = allEvents.find(e => String(e.id) === cId && !String(e.id).endsWith('-cleaning'));
        if (!ev) continue;
        chain.push(ev);
        const myCode = ev.extendedProps.code;
        if (myCode) {
          allEvents.forEach(e => {
            const eId = String(e.id);
            if (isPredecessorPart(e.extendedProps.predecessor_code, myCode, allEvents) && !String(e.id).endsWith('-cleaning') && !visited.has(eId)) {
              queue.push(eId);
            }
          });
        }
      }
      return chain.sort((a, b) => (a.extendedProps.stage_code || 0) - (b.extendedProps.stage_code || 0));
    };

    // 1. BACKWARD CASCADE (Kéo các predecessor về sát Pha Chế / Finished)
    for (const anchor of anchors) {
      const predCode = anchor.extendedProps.predecessor_code;
      if (!predCode) continue;

      // Công đoạn trước tách song song (PC1, PC2): kéo mọi lần
      const predEvs = predecessorEvents(predCode, allEvents);
      if (predEvs.length === 0) continue;

      const predChainMap = new Map();
      predEvs.forEach(predEv => buildPredChain(String(predEv.id)).forEach(e => predChainMap.set(String(e.id), e)));
      const predChain = [...predChainMap.values()].sort((a, b) => (b.extendedProps.stage_code || 0) - (a.extendedProps.stage_code || 0));
      if (predChain.length === 0) continue;

      const chainIds = new Set(predChain.map(e => String(e.id)));

      for (const ev of predChain) {
        await new Promise(r => setTimeout(r, 0)); // Yield thread to avoid freezing UI

        const evId = String(ev.id);
        const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));
        const myCode = ev.extendedProps.code;

        let latestEnd = null;
        if (myCode) {
          const succEv = allEvents.find(e => isPredecessorPart(e.extendedProps.predecessor_code, myCode, allEvents) && !String(e.id).endsWith('-cleaning'));
          if (succEv) {
            const succId = String(succEv.id);
            latestEnd = updatedTimesById[succId]?.start || new Date(succEv.start);
            // ĐGSC Online: chỉ cần bắt đầu không muộn hơn ĐGTC
            if (isOnlinePackEvents(ev, succEv)) {
              latestEnd = new Date(latestEnd.getTime() + (new Date(ev.end).getTime() - new Date(ev.start).getTime()));
            }
          }
        }
        if (!latestEnd) latestEnd = new Date(anchor.start);

        const duration = getDurationForEvent(ev, ev.getResources()[0]?.id);
        const resourceId = ev.getResources()[0]?.id;

        const cleaningDur = cleaningEv ? (new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime()) : 0;
        const adjustedLatestEnd = new Date(latestEnd.getTime() - cleaningDur);

        const unprocessed = [...chainIds].filter(id => id !== evId && !updatedTimesById[id]);
        const unprocessedCleaning = unprocessed.map(id => id.replace('-main', '-cleaning')).filter(cid => !updatedTimesById[cid]);

        // TẤT CẢ các event (chưa bị khóa) không thuộc chuỗi hiện tại đang xét đều phải được né (tránh chồng lấn)
        // Vì vậy ignoreIds sẽ bao gồm các event chưa khóa TRONG CHUỖI NÀY
        // Bất kỳ event nào khác trên lịch chưa khóa mà không nằm trong ignoreIds sẽ ĐƯỢC CÓ COI LÀ CHƯỚNG NGẠI VẬT!
        // Nhưng nếu chúng chưa khóa, chúng có thể bị kéo đi ở bước sau. Nếu coi chúng là chướng ngại vật, ta sẽ bị kẹt.
        // Giải pháp: ignoreIds MỞ RỘNG bao gồm TOÀN BỘ CÁC EVENT CHƯA KHÓA!
        // Như vậy Backward Cascade sẽ coi các event chưa khóa khác như "không tồn tại" và lấp vào chỗ của chúng.
        // Khi đến lượt các event đó, chúng sẽ bị Forward Cascade đẩy đi chỗ khác (vị trí trống tiếp theo).
        const allUnprocessed = allEvents.filter(e => !updatedTimesById[String(e.id)] && String(e.id) !== evId && (!cleaningEv || String(e.id) !== String(cleaningEv.id))).map(e => String(e.id));

        let ignoreIds = allUnprocessed; // Né mọi event đang bị khóa. Ignored mọi event chưa khóa.
        const stageCode = Number(ev.extendedProps?.stage_code);
        if (stageCode === 1 || stageCode === 2) {
          // Cho phép chồng chất đối với công đoạn Cân/Cấp phát để đảm bảo không lỗi
          ignoreIds = allEvents.map(e => String(e.id));
        }

        let newSlot = findPreviousAvailableSlot(resourceId, duration, adjustedLatestEnd, allEvents, offRanges, ignoreIds, updatedTimesById);

        // Ràng buộc Ngày NL: Không được kéo quá sát về quá khứ nếu vượt ngày NL
        const matDate = getMaterialStartDate(ev);
        if (matDate && newSlot.start < matDate) {
          // Nếu bị lố quá ngày nguyên liệu, buộc phải forward cascade từ ngày NL
          // Để đơn giản, ta tìm slot trống gần nhất sau ngày NL nhưng VẪN PHẢI kẹt trước adjustedLatestEnd (không đè lên successor)
          // Tuy nhiên findNextAvailableSlot có thể vượt quá adjustedLatestEnd. 
          // Tạm thời nếu chạm giới hạn NL, chúng ta giới hạn cứng tại matDate.
          newSlot.start = matDate;
          newSlot.end = new Date(matDate.getTime() + duration);
        }

        updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
        updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId, clearWarnings: true });

        if (cleaningEv) {
          const cId = String(cleaningEv.id);
          const cleanSlot = findPreviousAvailableSlot(resourceId, cleaningDur, latestEnd, allEvents, offRanges, ignoreIds, updatedTimesById);
          updatedTimesById[cId] = { start: cleanSlot.start, end: cleanSlot.end };
          updates.push({ id: cId, start: cleanSlot.start, end: cleanSlot.end, resourceId, clearWarnings: true });
        }
      }
    }

    // Lọc lại các sản phẩm/chuỗi CHƯA CÓ ANCHOR (Không có Pha Chế, Không có Hoàn Thành)
    // Các chuỗi này sẽ lấy event đầu tiên (stage_code nhỏ nhất) làm gốc và bắt đầu Forward Cascade từ NOW
    const unanchoredFirstEvents = allEvents.filter(e => {
      if (String(e.id).endsWith('-cleaning')) return false;
      if (updatedTimesById[String(e.id)]) return false;
      // Kiểm tra xem nó có predecessor không? Nếu KHÔNG có predecessor thì nó là sự kiện đầu tiên của chuỗi
      const pCode = e.extendedProps?.predecessor_code;
      if (!pCode) return true;
      const hasPred = allEvents.some(p => String(p.extendedProps?.code) === String(pCode));
      return !hasPred; // Nếu không có event predecessor nào trên lịch -> nó là khởi đầu
    });

    // 2. FORWARD CASCADE (Đẩy các successor và chuỗi tự do về phía tương lai vào các khoảng trống)
    // Tạo danh sách gốc phát: anchors + unanchoredFirstEvents
    console.log('forwardRoots size:', anchors.length, unanchoredFirstEvents.length);
    const forwardRoots = [...anchors, ...unanchoredFirstEvents].sort((a, b) => new Date(a.start).getTime() - new Date(b.start).getTime());

    for (const anchor of forwardRoots) {
      // Đối với unanchoredFirstEvents, ta Forward Cascade từ chính nó trước
      let chain = [];
      if (unanchoredFirstEvents.some(e => String(e.id) === String(anchor.id))) {
        chain = [anchor, ...buildSuccChain(String(anchor.id))];
      } else {
        const myCode = anchor.extendedProps.code;
        if (!myCode) continue;
        const succEv = allEvents.find(e => isPredecessorPart(e.extendedProps.predecessor_code, myCode, allEvents) && !String(e.id).endsWith('-cleaning'));
        if (!succEv) continue;
        if (updatedTimesById[String(succEv.id)]) continue;
        chain = buildSuccChain(String(succEv.id));
      }

      if (chain.length === 0) continue;

      for (const ev of chain) {
        await new Promise(r => setTimeout(r, 0)); // Yield thread to avoid freezing UI

        const evId = String(ev.id);
        if (updatedTimesById[evId]) continue;

        const cleaningEv = allEvents.find(e => String(e.id) === evId.replace('-main', '-cleaning'));
        const predCode = ev.extendedProps.predecessor_code;
        let earliestStart = new Date(); // Mặc định không được xếp trong quá khứ

        // Công đoạn trước tách song song (PC1, PC2): chờ mọi lần (lấy max qua từng lần)
        for (const predEv of predecessorEvents(predCode, allEvents)) {
          if (isOnlinePackEvents(predEv, ev)) {
            // ĐGSC Online → ĐGTC bắt đầu cùng ĐGSC
            const predStart = updatedTimesById[String(predEv.id)]?.start || new Date(predEv.start);
            earliestStart = new Date(Math.max(earliestStart.getTime(), predStart.getTime()));
          } else {
            const predId = String(predEv.id);
            const predEnd = updatedTimesById[predId]?.end || new Date(predEv.end);
            earliestStart = new Date(Math.max(earliestStart.getTime(), predEnd.getTime()));
            const predCleaningId = predId.replace('-main', '-cleaning');
            if (updatedTimesById[predCleaningId]) {
              earliestStart = new Date(Math.max(earliestStart.getTime(), updatedTimesById[predCleaningId].end.getTime()));
            } else {
              const predCleaning = allEvents.find(e => String(e.id) === predCleaningId);
              if (predCleaning) earliestStart = new Date(Math.max(earliestStart.getTime(), new Date(predCleaning.end).getTime()));
            }
          }
        }

        const matDate = getMaterialStartDate(ev);
        if (matDate && matDate > earliestStart) earliestStart = matDate;

        const resourceId = ev.getResources()[0]?.id;
        const duration = getDurationForEvent(ev, resourceId);

        // Tương tự, coi các event chưa khóa khác như "không tồn tại" để lấp vào chỗ của chúng
        const allUnprocessed = allEvents.filter(e => !updatedTimesById[String(e.id)] && String(e.id) !== evId && (!cleaningEv || String(e.id) !== String(cleaningEv.id))).map(e => String(e.id));
        const ignoreIds = allUnprocessed;

        let newSlot = findNextAvailableSlot(resourceId, duration, earliestStart, allEvents, offRanges, ignoreIds, updatedTimesById);
        let moldId = ev.extendedProps?.blister_mold_id;

        if (MOLD_STAGES.includes(Number(ev.extendedProps?.stage_code))) {
          let compatibleMolds = getCompatibleMolds(ev, resourceId);
          let foundMold = false;

          if (compatibleMolds && compatibleMolds.length > 0) {
            let tries = 0;
            while (!foundMold && tries < 200 && newSlot.start.getTime() < new Date("2050-01-01").getTime()) {
              for (let m of compatibleMolds) {
                if (isMoldAvailable(m.id, newSlot.start, newSlot.end, evId, updates, updatedTimesById)) {
                  moldId = m.id;
                  foundMold = true;
                  break;
                }
              }
              if (foundMold) break;
              // jump ahead by 12 hours to speed up search and prevent freeze
              newSlot = findNextAvailableSlot(resourceId, duration, new Date(newSlot.start.getTime() + 12 * 3600000), allEvents, offRanges, ignoreIds, updatedTimesById);
              tries++;
            }
          }
        }

        updatedTimesById[evId] = { start: newSlot.start, end: newSlot.end };
        updates.push({ id: evId, start: newSlot.start, end: newSlot.end, resourceId, blister_mold_id: moldId, clearWarnings: true });

        if (cleaningEv) {
          const cId = String(cleaningEv.id);
          const cleaningDur = new Date(cleaningEv.end).getTime() - new Date(cleaningEv.start).getTime();
          const cleanSlot = findNextAvailableSlot(resourceId, cleaningDur, newSlot.end, allEvents, offRanges, ignoreIds, updatedTimesById);
          updatedTimesById[cId] = { start: cleanSlot.start, end: cleanSlot.end };
          updates.push({ id: cId, start: cleanSlot.start, end: cleanSlot.end, resourceId, clearWarnings: true });
        }
      }
    }

    if (updates.length > 0) {
      let newPending = [...pendingChanges];
      calendarApi.batchRendering(() => {

        // Build a map of all events combining DOM events and new updates for color evaluation
        const eventMap = {};
        calendarApi.getEvents().forEach(e => {
          if (e.extendedProps?.code) {
            eventMap[e.extendedProps.code] = { start: e.start, end: e.end, resourceId: e.getResources?.()[0]?.id, quarantine_time_limit_hour: e.extendedProps.quarantine_time_limit_hour };
          }
        });
        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev && ev.extendedProps?.code) {
            eventMap[ev.extendedProps.code] = { start: u.start, end: u.end, resourceId: u.resourceId ?? ev.getResources?.()[0]?.id, quarantine_time_limit_hour: ev.extendedProps.quarantine_time_limit_hour };
          }
        });

        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev) {
            if (u.start && u.end) ev.setDates(u.start, u.end);
            if (u.clearWarnings) {
              const fullPlanInfo = { ...ev.extendedProps, start: u.start, end: u.end };
              const newColors = calculateFrontendColors(fullPlanInfo, eventMap);
              ev.setExtendedProp('warning_text', '');
              if (u.blister_mold_id) ev.setExtendedProp('blister_mold_id', u.blister_mold_id);
              ev.setExtendedProp('violation_colors', newColors.violation_colors);
              ev.setProp('backgroundColor', newColors.backgroundColor);
              ev.setProp('textColor', newColors.textColor);
            }
          }
          if (u.start && u.end && ev) {
            const changeObj = {
              id: u.id,
              start: u.start,
              end: u.end,
              blister_mold_id: u.blister_mold_id !== undefined ? u.blister_mold_id : ev.extendedProps?.blister_mold_id,
              resourceId: u.resourceId || (ev.getResources && ev.getResources().length ? ev.getResources()[0]?.id : (ev.extendedProps?.resourceId || ev._def?.resourceIds?.[0] || ev.resourceId)),
              title: ev.title,
              submit: ev.extendedProps?.submit,
              C_end: ev.extendedProps?.C_end || false
            };
            const existIdx = newPending.findIndex(p => String(p.id) === String(u.id));
            if (existIdx >= 0) newPending[existIdx] = { ...newPending[existIdx], ...changeObj };
            else newPending.push(changeObj);
          }
        });
      });
      setPendingChanges(newPending);

      // Khôi phục lại trạng thái frontend, không lưu lên server vội
      Swal.fire({
        icon: 'success',
        title: 'Hoàn thành dồn lịch!',
        html: `Đã dời vị trí và tạm thời xóa lỗi cho <b>${newPending.length}</b> sự kiện.<br>Hãy xem lại kết quả trên lịch và nhấn 💾 để LƯU THAY ĐỔI.`,
        timer: 3000
      });
    } else {
      Swal.fire('Thông báo', 'Lịch đã được tối ưu hóa tối đa, không cần điều chỉnh.', 'info');
    }
  };


  const handleFixAllWeighingViolations = async (targetEvent = null) => {

    Swal.fire({
      title: "Đang xử lý...",
      html: "Vui lòng đợi trong khi hệ thống điều chỉnh lỗi Cân Nguyên Liệu.",
      allowOutsideClick: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading()
    });

    await new Promise(resolve => setTimeout(resolve, 50));

    const calendarApi = calendarRef.current?.getApi();
    if (!calendarApi) return;
    const allEvents = calendarApi.getEvents().filter(e => e.display !== 'background' && !e.extendedProps?.is_personnel && !e.extendedProps?.is_running && !String(e.id).startsWith('personnel-'));

    const offRanges = offDays.map(d => {
      const start = new Date(`${d}T06:00:00`);
      const end = new Date(start.getTime() + 24 * 60 * 60 * 1000);
      return { start, end };
    }).sort((a, b) => a.start - b.start);

    // Tìm các lô Cân bị lỗi đen
    let weighingViolations = allEvents.filter(e => {
      let isWeighing = false;
      let stageCode = String(e.extendedProps?.stage_code);
      if (stageCode === "1" || stageCode === "2" || stageCode === "0") {
        isWeighing = true;
      } else {
        const res = e.getResources ? e.getResources()[0] : null;
        if (res && res.title) {
          const rTitle = res.title.toLowerCase();
          if (rTitle.includes('dispensing') || rTitle.includes('cân') || rTitle.includes('weighing')) {
            isWeighing = true;
          }
        }
      }

      let hasViolation = (e.backgroundColor && e.backgroundColor.toLowerCase() === '#4d4b4bff') || (e.extendedProps?.violation_colors?.includes('#4d4b4bff'));

      // Nếu có targetEvent, chỉ sửa lỗi cân của plan_master_id đó
      if (targetEvent) {
        if (String(e.extendedProps?.plan_master_id) !== String(targetEvent.extendedProps?.plan_master_id)) return false;
      }

      return isWeighing && hasViolation;
    });

    if (weighingViolations.length === 0) {
      Swal.fire("Thông báo", targetEvent ? "Lô Cân của chuỗi này không có lỗi đen." : "Không có công đoạn Cân nào bị lỗi đen trên lịch hiện tại.", "info");
      return;
    }

    let updates = [];
    let updatedTimesById = {};

    weighingViolations.forEach(weighingEvent => {
      let pmId = weighingEvent.extendedProps?.plan_master_id;
      let successor = allEvents.find(e => e.extendedProps?.plan_master_id === pmId && String(e.extendedProps?.predecessor_code) === String(weighingEvent.extendedProps?.code));

      if (!successor) {
        let others = allEvents.filter(e => e.extendedProps?.plan_master_id === pmId && parseInt(e.extendedProps?.stage_code) > 1 && Number(e.extendedProps?.stage_code) !== PRINT_STAGE);
        others.sort((a, b) => a.start - b.start);
        if (others.length > 0) successor = others[0];
      }

      if (successor) {
        let successorStart = updatedTimesById[successor.id] ? updatedTimesById[successor.id].start : successor.start;
        let resourceId = weighingEvent.getResources()[0]?.id || weighingEvent.resourceId;
        let durationMs = new Date(weighingEvent.end).getTime() - new Date(weighingEvent.start).getTime();

        let cleaningEvent = allEvents.find(e => String(e.id) === String(weighingEvent.id).replace('-main', '-cleaning'));

        let ignoreIds = [weighingEvent.id];
        if (cleaningEvent) ignoreIds.push(cleaningEvent.id);

        let newSlot = findPreviousAvailableSlot(resourceId, durationMs, successorStart, allEvents, offRanges, ignoreIds, updatedTimesById);

        updatedTimesById[weighingEvent.id] = { start: newSlot.start, end: newSlot.end };

        if (cleaningEvent) {
          let cleaningDuration = new Date(cleaningEvent.end).getTime() - new Date(cleaningEvent.start).getTime();
          let newCleaningStart = newSlot.end;
          let newCleaningEnd = new Date(newCleaningStart.getTime() + cleaningDuration);
          updatedTimesById[cleaningEvent.id] = { start: newCleaningStart, end: newCleaningEnd };

          updates.push({
            id: cleaningEvent.id,
            start: newCleaningStart,
            end: newCleaningEnd,
            resourceId: resourceId,
            clearWarnings: true
          });
        }

        updates.push({
          id: weighingEvent.id,
          start: newSlot.start,
          end: newSlot.end,
          resourceId: resourceId,
          clearWarnings: true
        });
      }
    });

    if (updates.length > 0) {
      let newPending = [...pendingChanges];

      calendarApi.batchRendering(() => {

        // Build a map of all events combining DOM events and new updates for color evaluation
        const eventMap = {};
        calendarApi.getEvents().forEach(e => {
          if (e.extendedProps?.code) {
            eventMap[e.extendedProps.code] = { start: e.start, end: e.end, resourceId: e.getResources?.()[0]?.id, quarantine_time_limit_hour: e.extendedProps.quarantine_time_limit_hour };
          }
        });
        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev && ev.extendedProps?.code) {
            eventMap[ev.extendedProps.code] = { start: u.start, end: u.end, resourceId: u.resourceId ?? ev.getResources?.()[0]?.id, quarantine_time_limit_hour: ev.extendedProps.quarantine_time_limit_hour };
          }
        });

        updates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev) {
            if (u.start && u.end) {
              ev.setDates(u.start, u.end);
            }
            if (u.clearWarnings) {
              const fullPlanInfo = { ...ev.extendedProps, start: u.start, end: u.end };
              const newColors = calculateFrontendColors(fullPlanInfo, eventMap);
              ev.setExtendedProp('warning_text', '');
              ev.setExtendedProp('violation_colors', newColors.violation_colors);
              ev.setProp('backgroundColor', newColors.backgroundColor);
              ev.setProp('textColor', newColors.textColor);
            }
          }
          if (u.start && u.end && ev) {
            const changeObj = {
              id: u.id,
              start: u.start,
              end: u.end,
              resourceId: u.resourceId || (ev.getResources && ev.getResources().length ? ev.getResources()[0]?.id : (ev.extendedProps?.resourceId || ev._def?.resourceIds?.[0] || ev.resourceId)),
              title: ev.title,
              submit: ev.extendedProps?.submit,
              C_end: ev.extendedProps?.C_end || false
            };
            const existIdx = newPending.findIndex(p => String(p.id) === String(u.id));
            if (existIdx >= 0) {
              newPending[existIdx] = { ...newPending[existIdx], ...changeObj };
            } else {
              newPending.push(changeObj);
            }
          }
        });
      });

      setPendingChanges(newPending);
      Swal.fire("Thành công", `Đã điều chỉnh ${updates.filter(u => u.start && !String(u.id).includes('-cleaning')).length} lô Cân bị lỗi đen.`, "success");
    } else {
      Swal.fire("Thông báo", "Không có công đoạn Cân nào cần điều chỉnh.", "info");
    }
  };

  const skipOffDays = (date, offRanges) => {
    let current = new Date(date);
    let crossed = true;
    while (crossed) {
      crossed = false;
      for (const off of offRanges) {
        if (current >= off.start && current < off.end) {
          current = new Date(off.end);
          crossed = true;
          break;
        }
        if (current < off.start) break;
      }
    }
    return current;
  };

  const offRanges = useMemo(
    () => buildOffRanges(offDays),
    [offDays]
  );

  /// 3 Ham sử lý thay đôi sự kiện

  // --- FRONTEND UNDO LOGIC ---
  const takeSnapshot = () => {
    if (!calendarRef.current) return;
    const allEvents = calendarRef.current.getApi().getEvents().filter(ev => !ev.extendedProps?.is_running).map(ev => ({
      id: ev.id,
      start: ev.start ? ev.start.toISOString() : null,
      end: ev.end ? ev.end.toISOString() : null,
      resourceId: ev.getResources()[0]?.id,
      start_clearning: ev.extendedProps.start_clearning,
      end_clearning: ev.extendedProps.end_clearning
    }));
    currentSnapshotRef.current = { events: allEvents, pendingChanges: [...pendingChanges] };
  };

  const commitSnapshot = () => {
    const snapshotToCommit = currentSnapshotRef.current;
    if (snapshotToCommit) {
      setUndoStack(prev => {
        const newStack = [...prev, snapshotToCommit];
        if (newStack.length > 5) newStack.shift();
        return newStack;
      });
      currentSnapshotRef.current = null;
    }
  };

  const handleUndoFrontend = () => {
    if (undoStack.length === 0) {
      Swal.fire({ title: 'Ho�n t�c nh�p', text: 'Kh�ng c� thao t�c k�o th? n�o d? ho�n t�c.', icon: 'info', timer: 1500, showConfirmButton: false });
      return;
    }
    const lastState = undoStack[undoStack.length - 1];

    const calendarApi = calendarRef.current.getApi();
    const currentEvents = calendarApi.getEvents();
    const currentEventsMap = new Map();
    currentEvents.forEach(ev => currentEventsMap.set(String(ev.id), ev));

    calendarApi.batchRendering(() => {
      lastState.events.forEach(item => {
        const ev = currentEventsMap.get(String(item.id));
        if (ev) {
          const currentStart = ev.start ? ev.start.toISOString() : null;
          const currentEnd = ev.end ? ev.end.toISOString() : null;
          const currentRes = ev.getResources()[0]?.id || null;

          if (currentStart !== item.start || currentEnd !== item.end) {
            if (item.start && item.end) {
              ev.setDates(new Date(item.start), new Date(item.end), { maintainDuration: false });
            }
          }

          if (currentRes !== item.resourceId && item.resourceId) {
            ev.setResources([item.resourceId]);
          }

          if (ev.extendedProps.start_clearning !== item.start_clearning) {
            ev.setExtendedProp('start_clearning', item.start_clearning);
          }
          if (ev.extendedProps.end_clearning !== item.end_clearning) {
            ev.setExtendedProp('end_clearning', item.end_clearning);
          }
        }
      });
    });
    setPendingChanges(lastState.pendingChanges);
    setUndoStack(prev => prev.slice(0, -1));
  };

  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.ctrlKey && (e.key === 'z' || e.key === 'Z')) {
        e.preventDefault();
        handleUndoFrontend();
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [undoStack, pendingChanges]);
  // --- END FRONTEND UNDO LOGIC ---

  const handleGroupEventDrop = (info, selectedEvents, toggleEventSelect, handleEventChange) => {

    if (!authorization) {
      info.revert();
      return false;
    }

    const draggedEvent = info.event;
    const delta = info.delta;
    const calendarApi = info.view.calendar;

    // Không dùng info.revert() nữa để tránh xung đột FullCalendar nội bộ
    // info.revert();

    // Xác định danh sách sự kiện bị kéo
    // Nếu event bị kéo chưa được chọn, ta kéo chính nó (coi như nhóm 1)
    const isUnselected = !selectedEvents.some(ev => String(ev.id) === String(draggedEvent.id));
    const eventsToMove = isUnselected ? [draggedEvent] : selectedEvents.map(s => calendarApi.getEventById(s.id)).filter(Boolean);

    // Weighing Scheduler: kéo theo nhóm mà có lịch ngoài phạm vi (inWeighScope) thì trả về chỗ cũ.
    // Lúc này lịch đang kéo đã nằm ở phòng mới nên xét theo phòng cũ.
    if (weighOnly && eventsToMove.some(ev => !(String(ev.id) === String(draggedEvent.id) && info.oldResource
      ? eventInWeighScope(ev, info.oldResource)
      : eventInWeighScope(ev)))) {
      info.revert();
      Swal.fire({ icon: 'warning', title: scopeMsg, text: 'Bỏ chọn các lịch khác rồi kéo lại.' });
      return false;
    }

    const batchUpdates = [];

    if (isCascadeMode) {
      Swal.fire({
        title: 'Đang xử lý tịnh tuyến sự kiện...! Vui lòng chờ giây lát.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
      });
    }

    setTimeout(() => {
      let isQuotaMissing = false;
      const missingQuota = []; // "lô → phòng" thiếu định mức, để báo người dùng

      // 1. Tính toán delta và kiểm tra định mức cho từng event
      const eventConfigs = eventsToMove.map(event => {
        if (!event) return null;
        let trueDurMs = 0;

        if (!workingSunday) {
          const baseProcessCode = event._def.extendedProps.process_code?.split('_').slice(0, 2).join('_');
          let lookupCode = baseProcessCode + "_" + event._def.resourceIds[0];
          let stage_code = event._def.extendedProps.stage_code;
          let is_clearning = event._def.extendedProps.is_clearning;

          if (stage_code == 9) {
            // Không check định mức cho stage_code == 9, giữ nguyên thời gian hiện tại
            trueDurMs = event.end ? event.end.getTime() - event.start.getTime() : 0;
          } else {
            let quota_event = quota.find(q =>
              quotaCodesFor(lookupCode, stage_code, event._def.extendedProps.weigh_index).includes(q.process_code) &&
              q.stage_code == stage_code
            );

            if (quota_event === undefined) {
              isQuotaMissing = true;
              const room = calendarApi.getResourceById(event._def.resourceIds[0]);
              missingQuota.push(`${event.title}${room ? ` → ${room.title}` : ''}`.replace(/</g, '&lt;'));
            } else {
              let m_time = timeToMilliseconds(quota_event.m_time);
              let p_time = event._def.extendedProps.first_in_campaign ? timeToMilliseconds(quota_event.p_time) : 0;

              if (is_clearning) {
                if (event.title == "VS-II") m_time = timeToMilliseconds(quota_event.C2_time);
                else m_time = timeToMilliseconds(quota_event.C1_time);
                trueDurMs = m_time; // Clearing time is not multiplied by percent_parkaging
              } else {
                let ratio = 1;
                if ([1, 7, PRINT_STAGE].includes(Number(event._def.extendedProps.stage_code)) && event._def.extendedProps.percent_parkaging) {
                  ratio = event._def.extendedProps.percent_parkaging;
                }
                trueDurMs = (m_time + p_time) * ratio;
              }
            }
          }
        } else {
          trueDurMs = event.end ? event.end.getTime() - event.start.getTime() : 0;
        }

        // WeighAssist: khối cân nháp giữ thời lượng đã gợi ý / kéo dãn (định mức ở trên chỉ tính cho 1 lô,
        // khối ghép nhiều lô sẽ bị co lại); vẫn chặn phòng thiếu định mức như trên
        if ((event._def.extendedProps.is_weigh_draft || event._def.extendedProps.is_sp_draft) && event.end) { // + khối ĐGTC nháp (OfflineSp)
          trueDurMs = event.end.getTime() - event.start.getTime();
        }

        const resId = String(event.id) === String(draggedEvent.id)
          ? (info.newResource?.id || event.getResources?.()[0]?.id || draggedEvent.getResources?.()[0]?.id)
          : event.getResources?.()[0]?.id;

        return { event, trueDurMs, resId };
      }).filter(Boolean);

      if (isQuotaMissing) {
        // Chưa áp thay đổi nào: trả lịch vừa kéo về đúng giờ / phòng cũ (FullCalendar đã dời nó lúc thả)
        info.revert();
        Swal.fire({
          icon: 'warning',
          title: 'Thiếu Định Mức',
          html: `Phòng đích chưa có định mức cho:<br><b>${missingQuota.join('<br>')}</b><br>Lịch đã được trả về vị trí cũ.`,
        });
        return;
      }

      const initialOffset = delta.milliseconds + delta.days * 24 * 60 * 60 * 1000;

      // Hàm tính tổng thời gian làm việc giữa 2 mốc thời gian
      const getWorkingTimeBetween = (start, end, offRanges) => {
        let s = new Date(start).getTime();
        let e = new Date(end).getTime();
        let isNegative = false;
        if (s > e) {
          let temp = s; s = e; e = temp;
          isNegative = true;
        }
        let total = e - s;
        for (const off of offRanges) {
          const offS = off.start.getTime();
          const offE = off.end.getTime();
          const overlapS = Math.max(s, offS);
          const overlapE = Math.min(e, offE);
          if (overlapS < overlapE) {
            total -= (overlapE - overlapS);
          }
        }
        return isNegative ? -total : total;
      };

      // Hàm cộng thêm thời gian làm việc vào 1 mốc thời gian
      const addWorkingTime = (start, workingMs, offRanges) => {
        let current = workingMs > 0 ? skipOffDays(new Date(start), offRanges).getTime() : new Date(start).getTime();
        if (workingMs === 0) return new Date(current);

        let remaining = Math.abs(workingMs);
        const direction = workingMs > 0 ? 1 : -1;

        while (remaining > 0) {
          let nextOff = null;
          for (const off of offRanges) {
            if (direction > 0) {
              if (off.start.getTime() >= current && (!nextOff || off.start.getTime() < nextOff.start.getTime())) {
                nextOff = off;
              }
            } else {
              if (off.end.getTime() <= current && (!nextOff || off.end.getTime() > nextOff.end.getTime())) {
                nextOff = off;
              }
            }
          }

          if (nextOff) {
            let timeUntilOff = direction > 0 ? (nextOff.start.getTime() - current) : (current - nextOff.end.getTime());
            if (timeUntilOff >= remaining) {
              current += direction * remaining;
              remaining = 0;
            } else {
              current = direction > 0 ? nextOff.end.getTime() : nextOff.start.getTime();
              remaining -= timeUntilOff;
            }
          } else {
            current += direction * remaining;
            remaining = 0;
          }
        }
        return new Date(current);
      };

      const generateBatchUpdates = (currentOffset) => {
        const draggedOriginalStart = info.oldEvent.start;
        const currentDraggedNewStart = new Date(draggedOriginalStart.getTime() + currentOffset);
        const currentDraggedShiftedStart = !workingSunday ? skipOffDays(currentDraggedNewStart, offRanges) : currentDraggedNewStart;
        const currentWorkingShiftMs = !workingSunday ? getWorkingTimeBetween(draggedOriginalStart, currentDraggedShiftedStart, offRanges) : currentOffset;

        return eventConfigs.map(conf => {
          const isDragged = String(conf.event.id) === String(info.event.id);
          const event_start = isDragged ? info.oldEvent.start : conf.event.start;
          let newStart;
          let newEnd;

          if (!workingSunday) {
            newStart = addWorkingTime(event_start, currentWorkingShiftMs, offRanges);
            newStart = skipOffDays(newStart, offRanges);
            newEnd = addWorkingTime(newStart, conf.trueDurMs, offRanges);
          } else {
            newStart = new Date(event_start.getTime() + currentOffset);
            newEnd = new Date(isDragged ? (info.oldEvent.end ? info.oldEvent.end.getTime() + currentOffset : event_start.getTime() + currentOffset) : (conf.event.end ? conf.event.end.getTime() + currentOffset : event_start.getTime() + currentOffset));
          }

          let moldId = conf.event._def.extendedProps.blister_mold_id;
          if (MOLD_STAGES.includes(Number(conf.event._def.extendedProps.stage_code))) {
            let catId = conf.event._def.extendedProps.product_caterogy_id;
            if (catId) {
              let compatible = getCompatibleMolds(conf.event, conf.resId);

              let concurrentCount = (mId) => {
                let c = 0;
                for (let e of calendarApi.getEvents()) {
                  if (String(e.id) === String(conf.event.id) || String(e.id).endsWith('-cleaning')) continue;
                  if (MOLD_STAGES.includes(Number(e.extendedProps?.stage_code)) && String(e.extendedProps?.blister_mold_id) === String(mId)) {
                    if (newStart < e.end && newEnd > e.start) c++;
                  }
                }
                return c;
              };

              // Khuôn đang gán chỉ được giữ lại khi còn nằm trong định mức của SP,
              // lắp được cho máy của phòng đích và chưa quá số lượng khuôn.
              let keep = false;
              if (moldId) {
                let current = compatible.find(m => String(m.id) === String(moldId));
                keep = !!current && concurrentCount(moldId) < (Number(current.amount) || 0);
              }

              if (!keep) {
                moldId = null;
                for (let m of compatible) {
                  if (concurrentCount(m.id) < (Number(m.amount) || 0)) {
                    moldId = m.id;
                    break;
                  }
                }
              }
            }
          }

          return {
            id: conf.event.id,
            blister_mold_id: moldId,
            start: newStart.toISOString(),
            end: newEnd.toISOString(),
            resourceId: conf.resId || null,
            title: conf.event.title,
            submit: conf.event._def.extendedProps.submit,
            _event: conf.event,
            originalStart: event_start
          };
        });
      };

      let currentOffset = initialOffset;
      let batchUpdates = generateBatchUpdates(currentOffset);

      // 1b. "Hút" lô đầu tiên (trên mỗi phòng) vào lô/vệ sinh liền trước cùng phòng + cùng công đoạn:
      //   - thả đè lên lô/vệ sinh trước  -> lùi cả nhóm ra liền sau nó
      //   - thả cách nó <= MAGNET_MS      -> kéo cả nhóm sát vào nó
      // Bỏ qua stage_code 1, 2 (Cân - được chạy song song) và 8 (Bảo trì), giống quy tắc trùng giờ của Gantt.
      const MAGNET_MS = 60 * 60 * 1000;
      const getMagnetAdjustMs = (updates) => {
        const movedSet = new Set(updates.map(u => String(u.id)));
        const firstByRes = {};
        updates.forEach(u => {
          if (String(u.id).includes('-cleaning') || !u.resourceId) return;
          if ([1, 2, 8].includes(Number(u._event?.extendedProps?.stage_code))) return;
          const cur = firstByRes[u.resourceId];
          if (!cur || new Date(u.start) < new Date(cur.start)) firstByRes[u.resourceId] = u;
        });

        let push = 0;
        let pull = null;
        const allEvs = calendarApi.getEvents();
        Object.entries(firstByRes).forEach(([resId, first]) => {
          const fs = new Date(first.start).getTime();
          const stageCode = roomStageGroup(first._event?.extendedProps?.stage_code);
          let prevEnd = null;
          allEvs.forEach(e => {
            const id = String(e.id);
            if (movedSet.has(id) || movedSet.has(id.replace('-cleaning', '-main'))) return;
            if (e.display === 'background' || e.extendedProps?.is_personnel || id.endsWith('-theory')) return;
            if (!e.start || !e.end || String(e.getResources()[0]?.id) !== String(resId)) return;
            if (roomStageGroup(e.extendedProps?.stage_code) !== stageCode) return;
            if (e.start.getTime() > fs) return;
            if (prevEnd === null || e.end.getTime() > prevEnd) prevEnd = e.end.getTime();
          });
          if (prevEnd === null) return;
          if (prevEnd > fs) {
            push = Math.max(push, prevEnd - fs);
          } else if (fs - prevEnd <= MAGNET_MS) {
            pull = pull === null ? fs - prevEnd : Math.min(pull, fs - prevEnd);
          }
        });
        return push > 0 ? push : (pull ? -pull : 0);
      };

      for (let i = 0; i < 5; i++) {
        const adjust = getMagnetAdjustMs(batchUpdates);
        if (adjust === 0) break;
        const candidate = generateBatchUpdates(currentOffset + adjust);
        // Kéo sát vào mà lại sinh chồng lấn (vd. vướng ngày nghỉ, phòng khác trong nhóm) thì giữ vị trí cũ
        if (adjust < 0 && getMagnetAdjustMs(candidate) > 0) break;
        currentOffset += adjust;
        batchUpdates = candidate;
        if (adjust < 0) break;
      }

      // 1c. Giãn lan truyền trong phòng (khi không bật chế độ Cascade):
      // các lô phía sau (lô SX + VS của nó đi cùng nhau) bị chồng lấn thì đẩy ra liền sau lô đứng trước,
      // gặp khoảng trống thì khoảng trống hấp thu phần chồng lấn và dừng lan truyền.
      // Chỉ ĐẨY TRỄ, không kéo sớm. Bỏ qua Cân (1, 2) và Bảo trì (8); lô đã hoàn thành / đang giữ phòng là vật cản cố định.
      if (!isCascadeMode) {
        const movedIdSet = new Set(batchUpdates.map(u => String(u.id)));
        const allEvs = calendarApi.getEvents();
        const baseId = (id) => String(id).replace(/-(main|cleaning)$/, '');
        const skipStage = (sc) => [1, 2, 8].includes(Number(sc));
        const usable = (e) => e.start && e.display !== 'background' && !e.extendedProps?.is_personnel && !String(e.id).endsWith('-theory');

        const movedByRes = {};
        batchUpdates.forEach(u => {
          if (!u.resourceId || skipStage(u._event?.extendedProps?.stage_code)) return;
          (movedByRes[u.resourceId] = movedByRes[u.resourceId] || []).push(u);
        });

        Object.entries(movedByRes).forEach(([resId, moved]) => {
          // PC (3) và THT (4) dùng chung phòng được (lần tách THT ở phòng PC, 11/12/2026) → coi là một nhóm khi giãn trong phòng
          const roomFamily = (sc) => ([3, 4].includes(Number(sc)) ? 34 : roomStageGroup(sc));
          const stageCodes = new Set(moved.map(u => roomFamily(u._event?.extendedProps?.stage_code)));
          const minS = Math.min(...moved.map(u => new Date(u.start).getTime()));

          // Khoảng thời gian đã bị chiếm: lô vừa thả + lô cố định (đã hoàn thành / đang giữ phòng).
          // key = mã lô gốc, để VS không bị coi là chồng lấn với chính lô SX của nó.
          const occupied = moved.map(u => ({ a: new Date(u.start).getTime(), b: new Date(u.end).getTime(), key: baseId(u.id) }));
          // Lô SX được kéo một mình (không chọn kèm VS) -> VS của nó phải đi theo
          const movedMainByKey = {};
          moved.forEach(u => {
            if (String(u.id).endsWith('-main') && u.originalStart) movedMainByKey[baseId(u.id)] = u;
          });

          const unitsMap = {};
          allEvs.forEach(e => {
            if (!usable(e) || movedIdSet.has(String(e.id))) return;
            if (String(e.getResources()[0]?.id) !== String(resId)) return;
            const end = (e.end || e.start).getTime();
            if (e.extendedProps?.is_running) { occupied.push({ a: e.start.getTime(), b: end, key: null }); return; }
            if (!stageCodes.has(roomFamily(e.extendedProps?.stage_code))) return;
            if (Number(e.extendedProps?.finished) === 1) { occupied.push({ a: e.start.getTime(), b: end, key: baseId(e.id) }); return; }
            const key = baseId(e.id);
            (unitsMap[key] = unitsMap[key] || []).push(e);
          });

          const units = Object.entries(unitsMap)
            .map(([key, members]) => ({
              key,
              members,
              start: Math.min(...members.map(m => m.start.getTime())),
            }))
            .filter(u => u.start >= minS || movedMainByKey[u.key])
            .sort((a, b) => a.start - b.start);

          // Dời cả cụm (lô + VS) sao cho mốc bắt đầu cụm = ns, giữ nguyên khoảng cách nội bộ
          const placeUnit = (unit, ns) => unit.members.map(m => {
            const mEnd = m.end || m.start;
            let s, e;
            if (!workingSunday) {
              s = addWorkingTime(ns, getWorkingTimeBetween(new Date(unit.start), m.start, offRanges), offRanges);
              e = addWorkingTime(s, getWorkingTimeBetween(m.start, mEnd, offRanges), offRanges);
            } else {
              s = new Date(ns.getTime() + (m.start.getTime() - unit.start));
              e = new Date(s.getTime() + (mEnd.getTime() - m.start.getTime()));
            }
            return { m, s, e };
          });

          units.forEach(unit => {
            let ns = new Date(unit.start);
            const main = movedMainByKey[unit.key];
            if (main) {
              // VS dời theo đúng độ dời của lô SX
              const oldS = new Date(main.originalStart);
              const newS = new Date(main.start);
              ns = !workingSunday
                ? addWorkingTime(ns, getWorkingTimeBetween(oldS, newS, offRanges), offRanges)
                : new Date(ns.getTime() + (newS.getTime() - oldS.getTime()));
            }
            let placed = placeUnit(unit, ns);
            for (let guard = 0; guard < 50; guard++) {
              const uS = Math.min(...placed.map(p => p.s.getTime()));
              const uE = Math.max(...placed.map(p => p.e.getTime()));
              const hit = occupied.filter(o => o.key !== unit.key && o.a < uE && o.b > uS);
              if (hit.length === 0) break;
              ns = new Date(Math.max(...hit.map(o => o.b)));
              if (!workingSunday) ns = skipOffDays(ns, offRanges);
              placed = placeUnit(unit, ns);
            }

            // Lô không bị dời thì không thành vật cản mới -> giữ nguyên chồng lấn cũ ngoài chuỗi lan truyền
            if (ns.getTime() === unit.start) return;
            placed.forEach(({ m, s, e }) => {
              occupied.push({ a: s.getTime(), b: e.getTime(), key: unit.key });
              if (s.getTime() === m.start.getTime()) return;
              batchUpdates.push({
                id: m.id,
                start: s.toISOString(),
                end: e.toISOString(),
                resourceId: resId,
                title: m.title,
                submit: m.extendedProps.submit,
                _event: m
              });
            });
          });
        });
      }

      // 2. Cascade Logic (Group Move)
      if (isCascadeMode) {
        const offset = currentOffset;
        const movedIds = new Set(batchUpdates.map(s => s.id));

        const resourceMinStart = {};
        batchUpdates.forEach(update => {
          const resId = update.resourceId;
          if (resId) {
            const originalStart = new Date(update.originalStart);
            const effectStart = new Date(Math.min(originalStart.getTime(), new Date(update.start).getTime()));
            if (!resourceMinStart[resId] || effectStart < resourceMinStart[resId]) {
              resourceMinStart[resId] = effectStart;
            }
          }
        });

        const sortedEvents = calendarApi.getEvents().filter(e => !e.extendedProps?.is_running && !e.extendedProps?.is_personnel && e.display !== 'background').sort((a, b) => a.start - b.start);
        const resourceLastEnd = {};
        batchUpdates.forEach(update => {
          const rId = update.resourceId;
          const ev = calendarApi.getEventById(update.id);
          if (ev) {
            let boundary;
            if (ev.extendedProps.end_clearning) {
              if (!workingSunday) {
                const clearingDur = getWorkingTimeBetween(new Date(update.originalStart), new Date(ev.extendedProps.end_clearning), offRanges);
                boundary = addWorkingTime(new Date(update.start), clearingDur, offRanges);
              } else {
                boundary = new Date(new Date(ev.extendedProps.end_clearning).getTime() + (new Date(update.start).getTime() - new Date(update.originalStart).getTime()));
              }
              if (boundary.getTime() < new Date(update.end).getTime()) {
                boundary = new Date(update.end);
              }
            } else {
              boundary = new Date(update.end);
            }
            if (!resourceLastEnd[rId] || (boundary && boundary > resourceLastEnd[rId])) {
              resourceLastEnd[rId] = boundary;
            }
          }
        });

        sortedEvents.forEach(otherEv => {
          const resId = otherEv.getResources()[0]?.id;
          const minS = resourceMinStart[resId];

          if (
            minS &&
            !movedIds.has(otherEv.id) &&
            otherEv.start >= minS &&
            !otherEv.extendedProps.finished
          ) {
            let ns = new Date(otherEv.start.getTime());
            if (offset < 0) {
              ns = new Date(ns.getTime() + offset);
            }

            const boundary = resourceLastEnd[resId];

            if (boundary && ns < boundary) {
              ns = new Date(boundary.getTime());

            }

            ns = skipOffDays(ns, offRanges);

            const actualShift = ns.getTime() - otherEv.start.getTime();
            let ne;

            if (!workingSunday) {
              const workingDur = getWorkingTimeBetween(otherEv.start, otherEv.end || otherEv.start, offRanges);
              ne = addWorkingTime(ns, workingDur, offRanges);
            } else {
              ne = new Date((otherEv.end || otherEv.start).getTime() + actualShift);
            }

            // Luôn tính newBoundary (ranh giới sau khi xử lý sự kiện này)
            // để sự kiện TIẾP THEO không bắt đầu trước khi sự kiện NÀY kết thúc
            let newBoundary;
            if (otherEv.extendedProps.end_clearning) {
              if (!workingSunday) {
                const clearingDur = getWorkingTimeBetween(otherEv.start, new Date(otherEv.extendedProps.end_clearning), offRanges);
                newBoundary = addWorkingTime(ns, clearingDur, offRanges);
              } else {
                newBoundary = new Date(new Date(otherEv.extendedProps.end_clearning).getTime() + actualShift);
              }
              if (newBoundary.getTime() < ne.getTime()) {
                newBoundary = ne;
              }
            } else {
              newBoundary = ne;
            }

            // Cập nhật resourceLastEnd: chỉ khi newBoundary LỚN HƠN giá trị hiện tại
            // Điều này đảm bảo ranh giới không bao giờ bị thu nhỏ bởi 1 sự kiện ngắn hơn
            if (!resourceLastEnd[resId] || newBoundary > resourceLastEnd[resId]) {
              resourceLastEnd[resId] = newBoundary;
            }

            if (actualShift !== 0) {

              batchUpdates.push({
                id: otherEv.id,
                start: ns.toISOString(),
                end: ne.toISOString(),
                resourceId: resId,
                title: otherEv.title,
                submit: otherEv.extendedProps.submit,
                _event: otherEv
              });
            }
          }
        });
      }

      // 3. Kiểm tra Overlap cho Batch Updates
      const allEventsNow = calendarApi.getEvents();
      const movedIds = new Set(batchUpdates.map(u => u.id));
      const allConflicts = [];

      batchUpdates.forEach(update => {
        const pseudoEvent = {
          id: update.id,
          start: new Date(update.start),
          end: new Date(update.end),
          getResources: () => [{ id: update.resourceId }],
          extendedProps: update._event.extendedProps || {},
          title: update.title
        };
        // Check overlap (bỏ qua những event nằm trong danh sách đang di chuyển)
        const c = detectOverlappingEvents(pseudoEvent, allEventsNow).filter(ev => !movedIds.has(ev.id));
        if (c.length > 0) {
          allConflicts.push({ event: pseudoEvent, conflicts: c });
        }
      });

      // Nếu có overlap và KHÔNG ở Cascade mode (Cascade mode tự động đẩy nên về lý thuyết không có overlap, nhưng an toàn vẫn check)
      /* Tạm thời bỏ tính năng cảnh báo chồng lấn lịch - Sẽ kiểm tra và triển khai sau
      if (allConflicts.length > 0) {
        if (isCascadeMode) Swal.close();

        const flatConflicts = [];
        allConflicts.forEach(item => flatConflicts.push(...item.conflicts));
        const uniqueConflicts = Array.from(new Map(flatConflicts.map(c => [c.id, c])).values());
        
        const conflictRows = uniqueConflicts.slice(0, 5).map(ev => {
            const props = ev.extendedProps || {};
            const product = props.product_name || ev.title || '—';
            const lot = props.actual_batch || props.batch_name || '—';
            const startFmt = ev.start ? new Date(ev.start).toLocaleString('vi-VN', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '';
            const endFmt = ev.end ? new Date(ev.end).toLocaleString('vi-VN', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '';
            return `
                <tr>
                  <td style="padding:6px 10px;border-bottom:1px solid #e2e8f0;font-weight:600;color:#1e40af">${product}</td>
                  <td style="padding:6px 10px;border-bottom:1px solid #e2e8f0;color:#7c3aed;font-weight:600">${lot}</td>
                  <td style="padding:6px 10px;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:12px">${startFmt} → ${endFmt}</td>
                </tr>`;
        }).join('');
        const moreText = uniqueConflicts.length > 5 ? `<div style="text-align:center;margin-top:8px;color:#94a3b8;font-size:12px">...và ${uniqueConflicts.length - 5} sự kiện khác</div>` : '';

        const isGroup = eventsToMove.length > 1;
        Swal.fire({
            title: '<span style="color:#dc2626;font-size:18px">⚠️ Phát Hiện Chồng Lấn Lịch!</span>',
            width: '680px',
            html: `
                <div style="text-align:left;font-family:inherit">
                  <p style="margin:0 0 12px;color:#475569;font-size:14px">
                    ${isGroup ? `<strong>NHÓM ${eventsToMove.length} sự kiện</strong> đang di chuyển` : `Sự kiện <strong style="color:#1e40af">${batchUpdates[0]._event.extendedProps?.product_name || batchUpdates[0].title}</strong>`}
                    đang <span style="color:#dc2626;font-weight:700">chồng thời gian</span> với ${uniqueConflicts.length} lịch sau:
                  </p>
                  <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;overflow:hidden;margin-bottom:12px">
                    <table style="width:100%;border-collapse:collapse">
                      <thead><tr style="background:#fee2e2">
                        <th style="padding:8px 10px;text-align:left;font-size:12px;color:#991b1b">🏷️ Sản phẩm</th>
                        <th style="padding:8px 10px;text-align:left;font-size:12px;color:#991b1b">📦 Lô</th>
                        <th style="padding:8px 10px;text-align:left;font-size:12px;color:#991b1b">🕐 Thời gian</th>
                      </tr></thead>
                      <tbody>${conflictRows}</tbody>
                    </table>
                    ${moreText}
                  </div>
                  <p style="margin:0;color:#64748b;font-size:13px">Bạn muốn xử lý như thế nào?</p>
                </div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sắp tiếp sau',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
        }).then((result) => {
            if (result.isConfirmed) {
                let currentOffset = initialOffset;
                let finalUpdates = batchUpdates;
                let currentConflicts = allConflicts;
                
                while (true) {
                    let maxAddOffset = 0;
                    let hasOverlap = false;

                    for (const item of currentConflicts) {
                        const bEvStart = new Date(item.event.start).getTime();
                        for (const cEv of item.conflicts) {
                            const cEvEnd = cEv.extendedProps?.end_clearning 
                                ? new Date(cEv.extendedProps.end_clearning).getTime() 
                                : (cEv.end ? cEv.end.getTime() : cEv.start.getTime());
                            
                            if (cEvEnd > bEvStart) {
                                const addOff = cEvEnd - bEvStart;
                                if (addOff > maxAddOffset) maxAddOffset = addOff;
                                hasOverlap = true;
                            }
                        }
                    }

                    if (!hasOverlap) break;

                    currentOffset += maxAddOffset;
                    finalUpdates = generateBatchUpdates(currentOffset);
                    
                    currentConflicts = [];
                    finalUpdates.forEach(update => {
                        const pseudoEvent = {
                            id: update.id,
                            start: new Date(update.start),
                            end: new Date(update.end),
                            getResources: () => [{ id: update.resourceId }],
                            extendedProps: update._event.extendedProps || {},
                            title: update.title
                        };
                        const c = detectOverlappingEvents(pseudoEvent, allEventsNow).filter(ev => !movedIds.has(ev.id));
                        if (c.length > 0) {
                            currentConflicts.push({ event: pseudoEvent, conflicts: c });
                        }
                    });
                    
                    if (currentConflicts.length === 0) break;
                }

                finalUpdates.forEach(u => {
                    const ev = calendarApi.getEventById(u.id);
                    if (ev) ev.setDates(new Date(u.start), new Date(u.end), { maintainDuration: false });
                });

                setPendingChanges(prev => {
                    const ids = new Set(finalUpdates.map(u => String(u.id)));
                    const filtered = prev.filter(e => !ids.has(String(e.id)));
                    const cleanUpdates = finalUpdates.map(u => { const ret = {...u}; delete ret._event; return ret; });
                    return [...filtered, ...cleanUpdates];
                });

                if (isUnselected) toggleEventSelect(draggedEvent);
            } else {
                setPendingChanges(prev => prev.filter(e => !movedIds.has(String(e.id))));
            }
        });
        return;
      }
      */

      // WeighAssist: vệ sinh của lịch cân luôn chạy ngay sau khi cân xong (cùng phòng, giữ thời lượng VS)
      const weighFollow = followWeighCleaning(calendarApi, batchUpdates);
      if (weighFollow.length) {
        const followIds = new Set(weighFollow.map(f => String(f.id)));
        batchUpdates = [...batchUpdates.filter(u => !followIds.has(String(u.id))), ...weighFollow];
      }
      // ĐGSC Online (lô kéo + lô bị đẩy theo) → ĐGTC cùng lô dời cùng giờ
      batchUpdates = withSecondaryFollow(calendarApi, batchUpdates);

      // 4. Áp dụng thay đổi nếu không có lỗi
      calendarApi.batchRendering(() => {
        batchUpdates.forEach(u => {
          const ev = calendarApi.getEventById(u.id);
          if (ev) ev.setDates(new Date(u.start), new Date(u.end), { maintainDuration: false });
        });
      });
      placeWeighCleaning(calendarApi, weighFollow);

      setPendingChanges(prev => {
        const ids = new Set(batchUpdates.map(e => e.id));
        const filtered = prev.filter(e => !ids.has(e.id));
        const cleanUpdates = batchUpdates.map(u => { delete u._event; return u; });
        return [...filtered, ...cleanUpdates];
      });


      commitSnapshot();
      if (isUnselected) {
        toggleEventSelect(draggedEvent);
      }

      calendarApi.render();
      if (isCascadeMode) Swal.close();
    }, 50);
  };

  ///
  const runCascadeLogic = (changedEvent, oldEvent) => {
    const deltaStart = changedEvent.start.getTime() - oldEvent.start.getTime();
    const deltaEnd = (changedEvent.end?.getTime() || 0) - (oldEvent.end?.getTime() || 0);
    const shift = Math.max(deltaStart, deltaEnd);

    let updates = [];

    if (shift !== 0) {
      const resourceId = changedEvent.getResources?.()[0]?.id;
      const originalStart = oldEvent.start;
      const calendarApi = calendarRef.current?.getApi();

      // 🔹 Cập nhật Cleaning Props cho chính sự kiện vừa thay đổi (PXV1)
      if (changedEvent.extendedProps.start_clearning && changedEvent.extendedProps.end_clearning) {
        const sc = new Date(changedEvent.end.getTime());
        const duration = new Date(changedEvent.extendedProps.end_clearning).getTime() - new Date(changedEvent.extendedProps.start_clearning).getTime();
        const ec = new Date(sc.getTime() + duration);
        changedEvent.setExtendedProp('start_clearning', sc.toISOString());
        changedEvent.setExtendedProp('end_clearning', ec.toISOString());
      }

      // Xuyên suốt cho resource hiện tại
      let lastEnd = changedEvent.extendedProps.end_clearning ? new Date(changedEvent.extendedProps.end_clearning) : changedEvent.end;
      const sortedEvents = calendarApi.getEvents().filter(e => !e.extendedProps?.is_running && !e.extendedProps?.is_personnel && e.display !== 'background').sort((a, b) => a.start - b.start);

      calendarApi.batchRendering(() => {
        sortedEvents.forEach(otherEv => {
          if (
            otherEv.id !== changedEvent.id &&
            otherEv.getResources?.()[0]?.id === resourceId &&
            otherEv.start >= originalStart &&
            !otherEv.extendedProps.finished // Only shift unfinished events
          ) {
            // 1. Dự định: 
            // Nếu dịch chuyển/tăng size (shift > 0): Giữ nguyên (Push-only)
            // Nếu dịch chuyển sang trái (shift < 0): Tịnh tiến theo (Parallel Pull)
            let ns = new Date(otherEv.start.getTime());
            if (shift < 0) {
              ns = new Date(ns.getTime() + shift);
            }

            // 2. Đẩy nếu chồng lấn
            if (lastEnd && ns < lastEnd) {
              ns = new Date(lastEnd.getTime());
            }

            // 3. Né ngày nghỉ
            ns = skipOffDays(ns, offRanges);

            const actualShift = ns.getTime() - otherEv.start.getTime();
            const ne = new Date((otherEv.end || otherEv.start).getTime() + actualShift);

            // 🔹 Chỉ xử lý và lưu nếu thực sự có thay đổi
            if (actualShift !== 0) {
              otherEv.setDates(ns, ne, { maintainDuration: true });

              // 4. Cập nhật boundary cho sự kiện tiếp theo
              // 🔹 Cập nhật props để mốc biên chuẩn
              if (otherEv.extendedProps.start_clearning && otherEv.extendedProps.end_clearning) {
                const sc_new = new Date(new Date(otherEv.extendedProps.start_clearning).getTime() + actualShift);
                const ec_new = new Date(new Date(otherEv.extendedProps.end_clearning).getTime() + actualShift);
                otherEv.setExtendedProp('start_clearning', sc_new.toISOString());
                otherEv.setExtendedProp('end_clearning', ec_new.toISOString());
              }

              lastEnd = otherEv.extendedProps.end_clearning
                ? new Date(otherEv.extendedProps.end_clearning)
                : ne;

              updates.push({
                id: otherEv.id,
                start: ns.toISOString(),
                end: ne.toISOString(),
                resourceId: resourceId,
                title: otherEv.title,
                submit: otherEv.extendedProps.submit
              });
            } else {
              // Nếu không đổi, vẫn cập nhật boundary cũ cho chuỗi
              lastEnd = otherEv.extendedProps.end_clearning ? new Date(otherEv.extendedProps.end_clearning) : ne;
            }
          }
        });
      });
    }
    return updates;
  };

  const handleEventChange = (changeInfo) => {
    const changedEvent = changeInfo.event;
    const oldEvent = changeInfo.oldEvent || changedEvent;

    // Cập nhật process_code nếu resourceId thay đổi
    const newResourceId = changedEvent.getResources?.()[0]?.id ?? null;
    if (newResourceId && changedEvent.extendedProps.process_code) {
      const baseProcessCode = changedEvent.extendedProps.process_code.split('_').slice(0, 2).join('_');
      changedEvent.setExtendedProp('process_code', baseProcessCode + "_" + newResourceId);
    }

    const _proceedWithOverlapCheck = () => {

      const hasCascadeOldEvent = !!changeInfo.oldEvent;

      const _applyEventChange = (changedEvRef, oldEvRef, resourceIdRef) => {
        // Create updates array starting with the changed event
        let updates = [{
          id: changedEvRef.id,
          start: changedEvRef.start.toISOString(),
          end: changedEvRef.end.toISOString(),
          resourceId: resourceIdRef,
          title: changedEvRef.title,
          submit: changedEvRef.extendedProps.submit
        }];

        // WeighAssist: kéo dãn / dời lịch cân (hoặc vệ sinh của nó) thì vệ sinh nằm lại ngay sau khi cân xong
        const weighApi = calendarRef.current?.getApi();
        const weighFollow = followWeighCleaning(weighApi, updates);
        if (weighFollow.length) {
          placeWeighCleaning(weighApi, weighFollow);
          const followIds = new Set(weighFollow.map(f => String(f.id)));
          updates = [...updates.filter(u => !followIds.has(String(u.id))), ...weighFollow];
        }

        // 🔹 Cascade Logic for single move/resize
        if (isCascadeMode && hasCascadeOldEvent) {
          Swal.fire({
            title: 'Đang xử lý Cascade...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
          });
          setTimeout(() => {
            const cascadeUpdates = runCascadeLogic(changedEvRef, oldEvRef);
            // ĐGSC Online (lô vừa sửa + lô bị đẩy theo) → ĐGTC cùng lô dời cùng giờ
            updates = withSecondaryFollow(weighApi, [...updates, ...cascadeUpdates]);
            setPendingChanges(prev => {
              const ids = new Set(updates.map(u => u.id));
              return [...prev.filter(e => !ids.has(e.id)), ...updates];
            });
            commitSnapshot();
            Swal.close();
          }, 50);
        } else {
          updates = withSecondaryFollow(weighApi, updates);
          setPendingChanges(prev => {
            const ids = new Set(updates.map(u => u.id));
            return [...prev.filter(e => !ids.has(e.id)), ...updates];
          });
          commitSnapshot();
        }
      };

      // Đã tắt hoàn toàn cảnh báo "Phát Hiện Chồng Lấn Lịch!" → luôn lưu thay đổi
      _applyEventChange(changedEvent, oldEvent, newResourceId);
    };

    // --- Room Link Logic ---
    const ext = changedEvent.extendedProps || {};
    if (ext.stage_code == 4 && newResourceId && ext.predecessor_code) {
      const calendarApiCheck = calendarRef.current?.getApi();
      const allEventsCheck = calendarApiCheck ? calendarApiCheck.getEvents() : [];
      const predEvent = allEventsCheck.find(e => e.extendedProps?.code === ext.predecessor_code);
      if (predEvent) {
        const predRoomId = predEvent.getResources?.()[0]?.id;
        if (predRoomId) {
          const link = roomLinks.find(l => l.source_room_id == predRoomId);
          if (link && link.target_room_id != newResourceId) {
            const targetRoomName = resources.find(r => r.id == link.target_room_id)?.title || link.target_room_id;
            Swal.fire({
              title: "⚠️ Cảnh Báo Liên Kết Phòng!",
              text: `Lô Trộn này theo quy định phải được xếp vào phòng: ${targetRoomName}. Bạn có chắc muốn tiếp tục xếp vào phòng khác?`,
              icon: "warning",
              showCancelButton: true,
              confirmButtonColor: "#3085d6",
              cancelButtonColor: "#d33",
              confirmButtonText: "Vẫn tiếp tục",
              cancelButtonText: "Hủy thao tác"
            }).then((result) => {
              if (result.isConfirmed) {
                _proceedWithOverlapCheck();
              } else {
                changeInfo.revert?.();
              }
            });
            return;
          }
        }
      }
    }

    _proceedWithOverlapCheck();
  };

  const handleEventMouseEnter = (info) => {
    // 1. Xử lý Lịch sử (nếu đang bật)
    if (showHistoryHover) {
      const eventId = info.event.id;
      if (eventId) {
        if (hoverTimeoutRef.current) {
          clearTimeout(hoverTimeoutRef.current);
        }
        hoverTimeoutRef.current = setTimeout(() => {
          setLoadingHistory(true);
          axios.get('/Schedual/audit/history', { params: { id: eventId } })
            .then(res => {
              setHistoryData(res.data);
              setLoadingHistory(false);
              setShowHistoryDialog(true);
            })
            .catch(err => {
              console.error("Error fetching history:", err);
              setLoadingHistory(false);
            });
        }, 250);
      }
    }

    // 2. Xử lý Chi tiết lịch (nếu đang bật)
    if (showDetailHover) {
      if (detailHoverTimeoutRef.current) {
        clearTimeout(detailHoverTimeoutRef.current);
      }
      detailHoverTimeoutRef.current = setTimeout(() => {
        setHoverDetailData({
          event: info.event,
          props: info.event._def.extendedProps,
          x: info.jsEvent.clientX,
          y: info.jsEvent.clientY
        });
      }, 200);
    }
  };

  const handleEventMouseLeave = () => {
    // Hủy tiến trình tải history nếu người dùng rời đi sớm
    if (hoverTimeoutRef.current) {
      clearTimeout(hoverTimeoutRef.current);
      hoverTimeoutRef.current = null;
    }

    // Hủy chi tiết lịch
    if (detailHoverTimeoutRef.current) {
      clearTimeout(detailHoverTimeoutRef.current);
      detailHoverTimeoutRef.current = null;
    }
    setHoverDetailData(null);
  };

  const handleDiscardChanges = () => {
    Swal.fire({
      title: 'Hủy thay đổi?',
      text: "Tất cả các sự kiện sẽ được trả về vị trí ban đầu. Bạn có chắc chắn?",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Đồng ý',
      cancelButtonText: 'Không',
      confirmButtonColor: '#d33'
    }).then((result) => {
      if (result.isConfirmed) {
        const calendarApi = calendarRef.current?.getApi();
        if (calendarApi) {
          calendarApi.batchRendering(() => {
            pendingChanges.forEach(p => {
              const ev = calendarApi.getEventById(p.id);
              if (ev) {
                const originalData = events.find(e => String(e.id) === String(p.id));
                if (originalData) {
                  ev.setDates(originalData.start, originalData.end);
                  if (originalData.resourceId) {
                    ev.setResources([originalData.resourceId]);
                  }
                  ev.setExtendedProp('warning_text', originalData.warning_text || '');
                  ev.setExtendedProp('violation_colors', originalData.violation_colors || []);
                }
              }
            });
          });
        }
        setPendingChanges([]);
        weighAssist.clearDrafts(); // WeighAssist: bỏ các khối cân nháp
        offlineSp.clearDrafts(); // OfflineSp: bỏ các khối ĐGTC nháp
      }
    });
  };

  ///
  const handleSaveChanges = async () => {
    if (!authorization) {
      info.revert();
      return false;
    }

    if (pendingChanges.length === 0) {
      Swal.fire({
        icon: 'info',
        title: 'Không có thay đổi',
        text: 'Bạn chưa thay đổi sự kiện nào.',
        timer: 2000,
        showConfirmButton: false,
      });
      return;
    }

    const reasonObj = {
      reason: "Cập Nhật Lịch",
      saveReason: false
    };

    setSaving(true);

    // Hiện popup loading - block mọi thao tác trong khi đang lưu
    Swal.fire({
      title: 'Đang lưu...',
      html: `Đang xử lý <b>${pendingChanges.length}</b> thay đổi, vui lòng chờ...`,
      allowOutsideClick: false,
      allowEscapeKey: false,
      showConfirmButton: false,
      didOpen: () => Swal.showLoading()
    });

    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;
    let startDate = toLocalISOString(activeStart);
    let endDate = toLocalISOString(activeEnd);
    const theoryHidden = JSON.parse(sessionStorage.getItem('theoryHidden'));

    // WeighAssist: khối cân nháp (chưa có lịch trong CSDL) ghi qua /Schedual/weighing/apply, phần còn lại như cũ
    const { draft: weighDraftChanges, other: afterWeigh } = weighAssist.splitChanges(pendingChanges);
    // OfflineSp: khối ĐGTC nháp ghi qua /Schedual/offline-sp/apply
    const { draft: spDraftChanges, other: realChanges } = offlineSp.splitChanges(afterWeigh);
    let weighResult = null;
    if (weighDraftChanges.length > 0) {
      try {
        Swal.update({ title: 'Đang lưu lịch cân nháp...' });
        weighResult = await weighAssist.saveDrafts({
          startDate: realChanges.length ? null : startDate,
          endDate: realChanges.length ? null : endDate,
          theory: theoryHidden,
        });
        // Nháp đã ghi: bỏ khỏi danh sách chờ lưu, lỗi ở bước sau không gửi lại
        setPendingChanges(prev => weighAssist.splitChanges(prev).other);
      } catch (err) {
        console.error('Lỗi lưu lịch cân nháp:', err.response?.data || err.message);
        setSaving(false);
        Swal.fire({ icon: 'error', title: 'Không lưu được lịch cân nháp', text: err.response?.data?.message || err.message });
        return;
      }
    }
    let spResult = null;
    if (spDraftChanges.length > 0) {
      try {
        Swal.update({ title: 'Đang lưu ĐGTC nháp...' });
        spResult = await offlineSp.saveDrafts({
          startDate: realChanges.length ? null : startDate,
          endDate: realChanges.length ? null : endDate,
          theory: theoryHidden,
        });
        setPendingChanges(prev => offlineSp.splitChanges(prev).other);
      } catch (err) {
        console.error('Lỗi lưu ĐGTC nháp:', err.response?.data || err.message);
        setSaving(false);
        Swal.fire({ icon: 'error', title: 'Không lưu được ĐGTC nháp', text: err.response?.data?.message || err.message });
        return;
      }
    }

    // ── Chia pendingChanges thành các batch nhỏ ──────────────────────────────
    const BATCH_SIZE = 50;
    // ĐGTC đi theo ĐGSC Online (follow_primary) chỉ để xem trên Gantt: server đặt lại theo ĐGSC khi lưu (syncOnlineSecondary)
    const allChanges = realChanges.filter(change => !change.follow_primary).map(change => ({
      id: change.id,
      start: dayjs(change.start).format('YYYY-MM-DD HH:mm:ss'),
      end: dayjs(change.end).format('YYYY-MM-DD HH:mm:ss'),
      resourceId: change.resourceId || null,
      title: change.title,
      C_end: change.C_end || false,
      blister_mold_id: change.blister_mold_id || null
    }));

    const totalBatches = Math.ceil(allChanges.length / BATCH_SIZE);
    let lastData = null;
    const secondaryWarnings = [];
    const printWarnings = [];

    try {
      for (let i = 0; i < totalBatches; i++) {
        const batchChanges = allChanges.slice(i * BATCH_SIZE, (i + 1) * BATCH_SIZE);
        const isLastBatch = i === totalBatches - 1;

        // Cập nhật loading với tiến độ
        Swal.update({
          title: `Đang lưu... (${i + 1}/${totalBatches})`,
          html: `Đang xử lý <b>${batchChanges.length}</b> thay đổi (đợt ${i + 1}/${totalBatches})...`,
        });

        const res = await axios.put('/Schedual/update', {
          reason: reasonObj,
          theory: theoryHidden,
          cascade: isCascadeMode,
          changes: batchChanges,
          // Chỉ gửi startDate/endDate ở đợt cuối để refresh calendar
          startDate: isLastBatch ? startDate : null,
          endDate: isLastBatch ? endDate : null,
        });

        let data = res.data;
        if (typeof data === 'string') {
          data = data.replace(/^<!--.*?-->/, '').trim();
          data = JSON.parse(data);
        }
        secondaryWarnings.push(...(data.secondary_warnings || []));
        printWarnings.push(...(data.print_warnings || []));
        lastData = data;
      }

      if (!lastData && weighResult) lastData = weighResult; // chỉ có khối cân nháp
      if (!lastData && spResult) lastData = spResult; // chỉ có khối ĐGTC nháp
      if (weighResult?.plan) setPlan(weighResult.plan);
      if (spResult?.plan) setPlan(spResult.plan);

      // Sau tất cả batch thành công
      if (lastData) {
        setEvents(lastData.events);
        if (lastData.resources) setResources(lastData.resources);
        setSumBatchByStage(lastData.sumBatchByStage);
      }
      setPendingChanges([]);
      // ✅ Reset selectedEvents sau khi lưu thành công
      // Tránh các event đã bỏ chọn bị kéo theo trong lần thao tác kế tiếp
      setSelectedEvents([]);
      selectedEventsRef.current = [];
      // Xóa toàn bộ highlight border vàng trên calendar
      clearAllEventSelection();
      setSaving(false);


      const weighProblems = weighResult?.problems || [];
      const spProblems = spResult?.problems || [];
      if (spResult) {
        // OfflineSp: báo số lô ĐGTC đã ghi và khối không ghi được
        Swal.fire({
          icon: spProblems.length ? 'warning' : 'success',
          title: `Đã lưu ĐGTC Offline ${spResult.saved_lots} lô`
            + (allChanges.length ? ` và ${allChanges.length} thay đổi khác` : ''),
          html: 'Lịch ĐGTC mới ở trạng thái <b>chưa submit</b>.'
            + (spProblems.length
              ? `<div style="text-align:left;margin-top:10px;color:#b45309"><b>Không ghi:</b><ul>${spProblems.map(p => `<li>${String(p).replace(/</g, '&lt;')}</li>`).join('')}</ul></div>`
              : '')
            + (secondaryWarnings.length
              ? `<div style="text-align:left;margin-top:10px;color:#b45309"><ul>${secondaryWarnings.map(p => `<li>${String(p).replace(/</g, '&lt;')}</li>`).join('')}</ul></div>`
              : ''),
          width: spProblems.length || secondaryWarnings.length ? 760 : 520,
          timer: spProblems.length || secondaryWarnings.length ? undefined : 2500,
          showConfirmButton: spProblems.length > 0 || secondaryWarnings.length > 0,
        });
      } else if (weighResult) {
        // WeighAssist: báo số lô cân đã ghi và khối không ghi được
        Swal.fire({
          icon: weighProblems.length ? 'warning' : 'success',
          title: `Đã lưu lịch cân ${weighResult.saved_lots} lô (${weighResult.saved_blocks} khối)`
            + (allChanges.length ? ` và ${allChanges.length} thay đổi khác` : ''),
          html: 'Lịch cân mới ở trạng thái <b>chưa submit</b>.'
            + (weighProblems.length
              ? `<div style="text-align:left;margin-top:10px;color:#b45309"><b>Không ghi:</b><ul>${weighProblems.map(p => `<li>${String(p).replace(/</g, '&lt;')}</li>`).join('')}</ul></div>`
              : ''),
          width: weighProblems.length ? 760 : 520,
          timer: weighProblems.length ? undefined : 2500,
          showConfirmButton: weighProblems.length > 0,
        });
      } else if (!showSecondaryWarnings(secondaryWarnings, [...new Set(printWarnings)])) {
        Swal.fire({
          icon: 'success',
          title: 'Thành công!',
          text: totalBatches > 1
            ? `Đã lưu ${allChanges.length} thay đổi trong ${totalBatches} đợt.`
            : 'Đã lưu tất cả thay đổi.',
          timer: 1500,
          showConfirmButton: false,
        });
      }

    } catch (err) {
      console.error('Lỗi khi lưu events:', err.response?.data || err.message);
      setSaving(false);
      // Server từ chối có lý do (403 ngoài phạm vi quyền, 422 khu thiếu định mức ĐGTC...) thì hiện đúng lý do
      const reason = [403, 422].includes(err.response?.status) ? err.response?.data?.message : null;
      Swal.fire({
        icon: 'error',
        title: reason ? 'Không lưu được thay đổi' : 'Lỗi!',
        text: reason || 'Không thể lưu thay đổi. Vui lòng thử lại.',
      });
    }
  };

  /// Xử lý Toggle sự kiện đang chọn: if đã chọn thì bỏ ra --> selectedEvents
  const selectedEventsRef = useRef([]);
  const toggleEventSelect = (event) => {
    setSelectedEvents((prevSelected) => {
      const exists = prevSelected.some(ev => ev.id === event.id);
      const newSelected = exists
        ? prevSelected.filter(ev => ev.id !== event.id)
        : [...prevSelected, { id: event.id, stage_code: event.extendedProps.stage_code, plan_master_id: event.extendedProps.plan_master_id }];

      // highlight DOM ngay lập tức
      const el = document.querySelector(`.fc-event[data-event-id="${event.id}"]`);
      if (exists) unmarkEventSelected(el); else markEventSelected(el);
      selectedEventsRef.current = newSelected;
      return newSelected;
    });
  };

  const handleEditEventClick = (event) => {
    if (!authorization) return;

    const props = event.extendedProps;

    // WeighAssist: khối cân nháp chưa có trong CSDL, hộp thoại sửa giờ lưu ngay nên không dùng được
    if (props.is_weigh_draft || props.is_sp_draft) {
      Swal.fire({ icon: 'info', title: props.is_sp_draft ? 'Khối ĐGTC nháp' : 'Khối cân nháp', html: 'Kéo thả / kéo dãn trên lịch để chỉnh, rồi bấm <b>💾</b> để lưu.' });
      return;
    }
    const startStr = moment(event.start).format('YYYY-MM-DDTHH:mm');
    const endStr = moment(event.end).format('YYYY-MM-DDTHH:mm');
    const currentResourceId = event.getResources()[0]?.id;
    // Lấy danh sách phòng được phép dựa trên process_code, stage_code và định mức (quota)
    let allowedResources = [];
    if (props.process_code && quota && quota.length > 0) {
      const baseProcessCode = props.process_code.split('_').slice(0, 2).join('_');
      const allowedRoomIds = quota
        .filter(q => q.process_code.startsWith(baseProcessCode + "_") && q.stage_code === props.stage_code && sameWeighIndex(q, props.stage_code, props.weigh_index))
        .map(q => q.room_id);

      if (allowedRoomIds.length > 0) {
        allowedResources = resources.filter(res => allowedRoomIds.includes(res.id));
      }
    }


    // Nếu không tìm thấy theo process_code, fallback về permisson_room_filter hoặc stage_code
    if (allowedResources.length === 0) {
      const allowedCodes = props.permisson_room_filter
        ? props.permisson_room_filter.split(',').map(s => s.trim())
        : [];

      allowedResources = resources.filter(res => {
        if (allowedCodes.length > 0) {
          return allowedCodes.includes(res.code);
        }
        return res.stage_code === props.stage_code;
      });
    }

    const roomOptions = allowedResources.map(res =>
      `<option value="${res.id}" ${res.id == currentResourceId ? 'selected' : ''}>${res.title}</option>`
    ).join('');

    const baseProcessCode = props.process_code ? props.process_code.split('_').slice(0, 2).join('_') : '';
    const currentQuota = (quota && props.process_code)
      ? quota.find(q => quotaCodesFor(baseProcessCode + "_" + currentResourceId, props.stage_code, props.weigh_index).includes(q.process_code)
        && q.stage_code == props.stage_code)
      : null;

    let p_time = currentQuota ? currentQuota.p_time : 0;
    let m_time = currentQuota ? currentQuota.m_time : 0;

    // Lấy định mức thực tế từ duration của event (ưu tiên hơn quota mặc định)
    if (event.start && event.end) {
      const durationHours = moment(event.end).diff(moment(event.start), 'hours', true);
      if (props.first_in_campaign == 1 || props.title_clearning == "VS-II") {
        m_time = durationHours - p_time;
      } else {
        m_time = durationHours;
      }
      // Làm tròn 2 chữ số thập phân
      m_time = Math.round(m_time * 100) / 100;
      if (m_time < 0) m_time = 0;
    }

    // Chuẩn bị danh sách lô đã chọn để hiển thị trong modal
    const currentSelectedEvents = selectedEventsRef.current || [];
    const selectedBatchListHtml = currentSelectedEvents.length > 0
      ? currentSelectedEvents.map((sel, idx) => {
        const api = calendarRef.current?.getApi();
        const ev = api?.getEventById(sel.id);
        const evTitle = ev ? ev.title : sel.id;
        return `<div style="padding: 4px 8px; background: #f0f7ff; border-radius: 4px; margin-bottom: 4px; font-size: 13px; border-left: 3px solid #3085d6;">
            ${idx + 1}. ${evTitle}
          </div>`;
      }).join('')
      : '<div style="padding: 8px; color: #999; font-style: italic;">Chưa có lô nào được chọn</div>';

    Swal.fire({
      title: 'Cập nhật lịch sản xuất',
      width: '550px',
      html: `
        <div style="text-align: left; padding: 10px;">
          <div style="display: flex; gap: 10px; margin-bottom: 15px;">
            <div style="flex: 1;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Định mức chuẩn bị (h):</label>
              <input type="number" id="swal-p-time" class="swal2-input" style="width: 100%; margin: 0; background: #f8f9fa;" value="${p_time}" readonly>
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-weight: bold; margin-bottom: 5px;">Định mức SX (h):</label>
              <input type="number" id="swal-m-time" class="swal2-input" style="width: 100%; margin: 0;" value="${m_time}">
            </div>
          </div>

          <div style="margin-bottom: 15px;">
            <label style="display: block; font-weight: bold; margin-bottom: 5px;">Thời gian bắt đầu:</label>
            <input type="datetime-local" id="swal-start" class="swal2-input" style="width: 100%; margin: 0;" value="${startStr}">
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; font-weight: bold; margin-bottom: 5px;">Thời gian kết thúc:</label>
            <input type="datetime-local" id="swal-end" class="swal2-input" style="width: 100%; margin: 0;" value="${endStr}">
          </div>

          <div style="margin-bottom: 15px;">
            <label style="display: block; font-weight: bold; margin-bottom: 5px;">Phòng:</label>
            <select id="swal-resource" class="swal2-select" style="width: 100%; margin: 0; display: block;">
              ${roomOptions}
            </select>
          </div>

          <div style="margin-top: 10px; border: 1px solid #e0e0e0; border-radius: 8px; padding: 12px; background: #fafafa;">
            <label style="display: block; font-weight: bold; margin-bottom: 8px;">Chế độ di chuyển:</label>
            <div style="display: flex; flex-direction: column; gap: 8px;">
              <label style="display: flex; align-items: center; font-weight: 500; cursor: pointer; padding: 6px 8px; border-radius: 6px; transition: background 0.2s;" id="swal-label-campaign">
                <input type="radio" name="swal-move-mode" id="swal-move-campaign" value="campaign" style="margin-right: 10px; width: 18px; height: 18px;" checked>
                Di chuyển cả chiến dịch
              </label>
              <label style="display: flex; align-items: center; font-weight: 500; cursor: pointer; padding: 6px 8px; border-radius: 6px; transition: background 0.2s;" id="swal-label-selected">
                <input type="radio" name="swal-move-mode" id="swal-move-selected" value="selected" style="margin-right: 10px; width: 18px; height: 18px;">
                Di chuyển các lô được chọn
              </label>
            </div>

            <div id="swal-selected-batches-container" style="display: none; margin-top: 10px; padding: 8px; background: #fff; border: 1px solid #e0e0e0; border-radius: 6px; max-height: 150px; overflow-y: auto;">
              <label style="display: block; font-weight: bold; margin-bottom: 6px; font-size: 13px; color: #555;">Danh sách lô đã chọn (${currentSelectedEvents.length}):</label>
              ${selectedBatchListHtml}
            </div>
          </div>
        </div>
      `,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Lưu',
      cancelButtonText: 'Hủy',
      didOpen: () => {
        const startInput = document.getElementById('swal-start');
        const endInput = document.getElementById('swal-end');
        const mTimeInput = document.getElementById('swal-m-time');
        const pTimeInput = document.getElementById('swal-p-time');

        const calculateEnd = () => {
          const mTime = parseFloat(mTimeInput.value) || 0;
          const pTime = parseFloat(pTimeInput.value) || 0;
          if (startInput.value && (mTime > 0 || pTime > 0)) {
            const newStart = moment(startInput.value);
            const duration = (props.first_in_campaign == 1 || props.title_clearning == "VS-II") ? (mTime + pTime) : mTime;
            const newEnd = newStart.clone().add(duration, 'hours');
            endInput.value = newEnd.format('YYYY-MM-DDTHH:mm');
          }
        };

        startInput.addEventListener('input', calculateEnd);
        mTimeInput.addEventListener('input', calculateEnd);

        // Toggle hiển thị danh sách lô khi chuyển radio
        const radioCampaign = document.getElementById('swal-move-campaign');
        const radioSelected = document.getElementById('swal-move-selected');
        const batchesContainer = document.getElementById('swal-selected-batches-container');
        const labelCampaign = document.getElementById('swal-label-campaign');
        const labelSelected = document.getElementById('swal-label-selected');

        const updateRadioStyle = () => {
          if (radioCampaign.checked) {
            labelCampaign.style.background = '#e8f4fd';
            labelSelected.style.background = 'transparent';
            batchesContainer.style.display = 'none';
          } else {
            labelCampaign.style.background = 'transparent';
            labelSelected.style.background = '#e8f4fd';
            batchesContainer.style.display = 'block';
          }
        };

        radioCampaign.addEventListener('change', updateRadioStyle);
        radioSelected.addEventListener('change', updateRadioStyle);
        updateRadioStyle();
      },
      preConfirm: () => {
        const start = document.getElementById('swal-start').value;
        const end = document.getElementById('swal-end').value;
        const resourceId = document.getElementById('swal-resource').value;
        const moveMode = document.querySelector('input[name="swal-move-mode"]:checked').value;
        const updateCampaign = moveMode === 'campaign';
        const moveSelectedBatches = moveMode === 'selected';

        const newMTime = parseFloat(document.getElementById('swal-m-time').value) || 0;
        const pTime = parseFloat(document.getElementById('swal-p-time').value) || 0;

        if (!start || !end || !resourceId) {
          Swal.showValidationMessage('Vui lòng nhập đầy đủ thông tin');
          return false;
        }

        // Nếu chọn "Di chuyển các lô được chọn", kiểm tra các lô có cùng chiến dịch không
        if (moveSelectedBatches) {
          const selEvents = selectedEventsRef.current || [];
          if (selEvents.length === 0) {
            Swal.showValidationMessage('Chưa có lô nào được chọn. Vui lòng chọn ít nhất 1 lô trước khi sử dụng chế độ này.');
            return false;
          }

          // Kiểm tra tất cả lô có cùng plan_master_id (cùng chiến dịch) không
          // Bỏ qua các sự kiện vệ sinh (id chứa "-cleaning") khi xét cùng chiến dịch
          const mainBatchEvents = selEvents.filter(ev => !String(ev.id).includes('-cleaning'));
          const uniqueCampaigns = [...new Set(mainBatchEvents.map(ev => ev.campaign_code))];
          if (uniqueCampaigns.length > 1) {
            Swal.showValidationMessage('Các lô được chọn không cùng chiến dịch! Trong 1 lần di chuyển, chỉ được chọn các lô thuộc cùng một chiến dịch.');
            return false;
          }
        }

        return { start, end, resourceId, updateCampaign, moveSelectedBatches, newMTime, pTime };
      }
    }).then((result) => {
      if (result.isConfirmed) {
        const { start, end, resourceId, updateCampaign, moveSelectedBatches, newMTime, pTime } = result.value;
        const api = calendarRef.current?.getApi();
        const eventToUpdate = api.getEventById(event.id);
        const { activeStart, activeEnd } = api.view;
        const theoryHidden = JSON.parse(sessionStorage.getItem('theoryHidden'));

        let changes = [];

        if (moveSelectedBatches) {
          // Chế độ di chuyển các lô được chọn:
          // Sắp xếp các sự kiện chính theo thời gian bắt đầu cũ và xếp chúng liên tục
          let currentStart = moment(start);
          const selEvents = selectedEventsRef.current || [];

          // Tách ra: sự kiện chính (-main)
          const mainIds = new Set();
          selEvents.forEach(sel => {
            const id = String(sel.id);
            if (!id.includes('-cleaning')) {
              mainIds.add(id);
            }
          });

          // Lấy danh sách các sự kiện chính và sắp xếp
          let sortedMainEvents = [];
          mainIds.forEach(mainId => {
            const ev = api.getEventById(mainId);
            if (ev) sortedMainEvents.push(ev);
          });
          sortedMainEvents.sort((a, b) => a.start - b.start);

          const processedIds = new Set();

          sortedMainEvents.forEach(ev => {
            let evNewStart = currentStart.clone();

            // Nếu người dùng thay đổi mTime, tính lại duration cho từng sự kiện được chọn
            let durationHours;
            if (newMTime > 0) {
              durationHours = (ev.extendedProps.first_in_campaign == 1 || ev.extendedProps.title_clearning == "VS-II") ? (newMTime + pTime) : newMTime;
            } else {
              durationHours = moment(ev.end).diff(moment(ev.start), 'hours', true);
            }

            let evNewEnd = evNewStart.clone().add(durationHours, 'hours');

            changes.push({
              id: ev.id,
              start: evNewStart.format('YYYY-MM-DD HH:mm:ss'),
              end: evNewEnd.format('YYYY-MM-DD HH:mm:ss'),
              resourceId: resourceId,
              title: ev.title,
              C_end: false
            });
            processedIds.add(ev.id);

            // Tự động di chuyển sự kiện vệ sinh tương ứng (dù người dùng có chọn hay không)
            const cleaningId = ev.id.replace('-main', '-cleaning');
            const cleanEv = api.getEventById(cleaningId);

            if (cleanEv && !processedIds.has(cleaningId)) {
              // Sự kiện vệ sinh nối liền sau sự kiện chính mới
              const cleanDurationMs = moment(cleanEv.end).diff(moment(cleanEv.start));
              const cleanNewStart = evNewEnd.clone();
              const cleanNewEnd = cleanNewStart.clone().add(cleanDurationMs, 'milliseconds');

              changes.push({
                id: cleanEv.id,
                start: cleanNewStart.format('YYYY-MM-DD HH:mm:ss'),
                end: cleanNewEnd.format('YYYY-MM-DD HH:mm:ss'),
                resourceId: resourceId,
                title: cleanEv.title,
                C_end: false
              });
              processedIds.add(cleaningId);

              currentStart = cleanNewEnd.clone();
            } else {
              currentStart = evNewEnd.clone();
            }
          });
        } else {
          // Chế độ mặc định: di chuyển sự kiện đơn (và cả chiến dịch nếu được chọn)
          changes = [{
            id: event.id,
            start: moment(start).format('YYYY-MM-DD HH:mm:ss'),
            end: moment(end).format('YYYY-MM-DD HH:mm:ss'),
            resourceId: resourceId,
            title: event.title,
            C_end: false
          }];
        }

        if (isCascadeMode && eventToUpdate && !moveSelectedBatches) {
          const oldEvent = {
            start: new Date(eventToUpdate.start),
            end: new Date(eventToUpdate.end)
          };

          // Cập nhật dates cho event object để runCascadeLogic hoạt động
          eventToUpdate.setDates(start, end, { maintainDuration: false });
          // Cập nhật resource nếu thay đổi
          if (eventToUpdate.getResources()[0]?.id !== resourceId) {
            // Lưu ý: FullCalendar không có setResource trực tiếp dễ dàng như setDates
            // Nhưng trong logic cascade, chúng ta chỉ quan tâm đến cùng resource.
          }

          const cascadeUpdates = runCascadeLogic(eventToUpdate, oldEvent);

          // Format lại cascadeUpdates cho API
          const formattedCascade = cascadeUpdates.map(u => ({
            ...u,
            start: moment(u.start).format('YYYY-MM-DD HH:mm:ss'),
            end: moment(u.end).format('YYYY-MM-DD HH:mm:ss'),
            C_end: false
          }));

          changes = [...changes, ...formattedCascade];
        }

        Swal.fire({
          title: 'Đang tải...',
          allowOutsideClick: false,
          didOpen: () => Swal.showLoading()
        });

        axios.put('/Schedual/update', {
          theory: theoryHidden,
          cascade: isCascadeMode,
          update_campaign: updateCampaign,
          move_selected_batches: moveSelectedBatches || false,
          keep_weigh_blocks: true, // lô ghép cân chung (công đoạn 1, 2) luôn đi cùng khối
          changes: changes,
          startDate: toLocalISOString(activeStart),
          endDate: toLocalISOString(activeEnd),
          reason: { reason: 'Cập Nhật Lịch' },
          newMTime: newMTime,
          pTime: pTime
        })
          .then(res => {
            let data = res.data;
            if (typeof data === "string") {
              data = JSON.parse(data.replace(/^<!--.*?-->/, "").trim());
            }
            setEvents(data.events);
            if (data.resources) setResources(data.resources);
            setSumBatchByStage(data.sumBatchByStage);

            if (showSecondaryWarnings(data.secondary_warnings, data.print_warnings)) return;
            Swal.fire({
              icon: 'success',
              title: 'Thành công',
              timer: 1000,
              showConfirmButton: false
            });
          })
          .catch(err => {
            Swal.fire({
              icon: 'error',
              title: 'Lỗi',
              text: err.response?.data?.message || 'Không thể cập nhật lịch'
            });
          });
      }
    });
  };

  /// Xử lý chọn 1 sự kiện -> selectedEvents
  const handleEventClick = (clickInfo) => {
    // Nếu bấm trúng nút ✏️ thì mở modal sửa nhanh và ngắt các xử lý khác (chọn event)
    if (clickInfo.jsEvent.target.closest('.edit-single-event-btn')) {
      handleEditEventClick(clickInfo.event);
      return;
    }

    const theoryHidden = JSON.parse(sessionStorage.getItem('theoryHidden'));

    const event = clickInfo.event;

    if (event.extendedProps.stage_code == 8) {
      return false;
    }

    // ALT + CLICK ghép sự kiện vệ sinh ngay sau sự kiện chính
    if (clickInfo.jsEvent.altKey && theoryHidden != 2) {

      if (!authorization) {
        clickInfo.revert();
        return false;
      }

      if (selectedEvents.length === 0) {
        return;
      }
      // Lấy instance calendar
      const calendar = clickInfo.view.calendar;

      selectedEvents.forEach(sel => {
        const mainId = sel.id;                // "28217-main"
        const cleanId = mainId.replace("-main", "-cleaning");

        const mainEvent = calendar.getEventById(mainId);
        const cleanEvent = calendar.getEventById(cleanId);

        if (!mainEvent || !cleanEvent) return;

        // đặt event vệ sinh ngay sau event chính
        const newStart = new Date(mainEvent.end);
        const duration = cleanEvent.end - cleanEvent.start;
        const newEnd = new Date(newStart.getTime() + duration);

        cleanEvent.setStart(newStart);
        cleanEvent.setEnd(newEnd);

        // trigger pending changes
        handleEventChange({ event: cleanEvent });
      });

      return;
    }


    // ALT + CLICK ghép sự kiện vệ sinh ngay sau sự kiện chính
    if (clickInfo.jsEvent.altKey && theoryHidden == 2) {


      if (userID !== 1 && userID !== 5) {
        return;
      }

      if (event._def.ui.backgroundColor != "#002af9ff") {
        alert('Chỉ Chọn Sự Kiện Đã Hoàn Thành')
        return;
      }

      if (selectedEvents.length === 0) {
        return;
      }

      // Lấy instance calendar
      const calendar = clickInfo.view.calendar;

      selectedEvents.forEach(sel => {

        const mainId = sel.id;
        const theoryId = mainId.replace("-main", "-main-theory");
        const cleanId = mainId.replace("-main", "-cleaning");
        const theoryCleanId = mainId.replace("-main", "-cleaning-theory");

        const mainEvent = calendar.getEventById(mainId);
        const theoryEvent = calendar.getEventById(theoryId);
        const cleanEvent = calendar.getEventById(cleanId);
        const theoryCleanEvent = calendar.getEventById(theoryCleanId);

        if (!mainEvent || !theoryEvent || !cleanEvent || !theoryCleanEvent) return;


        const newStart = new Date(mainEvent.start.getTime() + 15 * 60000);
        const newEnd = new Date(mainEvent.end.getTime() + 15 * 60000);

        theoryEvent.setStart(newStart);
        theoryEvent.setEnd(newEnd);
        handleEventChange({ event: theoryEvent });



        const newClearningStart = new Date(cleanEvent.start.getTime() + 15 * 60000);
        const newClearningEnd = new Date(cleanEvent.end.getTime() + 15 * 60000);

        theoryCleanEvent.setStart(newClearningStart);
        theoryCleanEvent.setEnd(newClearningEnd);

        // trigger pending changes   
        handleEventChange({ event: theoryCleanEvent });

      });

      return;
    }

    /// Copy nội dung event
    if (clickInfo.jsEvent.shiftKey) {
      const calendar = clickInfo.view.calendar;

      let eventsToCopy = selectedEventsRef.current;

      if (!eventsToCopy || eventsToCopy.length === 0) {
        eventsToCopy = [{ id: event.id }];
      }

      const rows = eventsToCopy.map(sel => {
        const ev = calendar.getEventById(sel.id);
        const resourceId = Number(ev._def.resourceIds?.[0]);

        if (!ev) return null;
        return [
          ev.title,
          resources.find(r => r.id == resourceId)?.title || '',
          ev.start?.toLocaleString(),
          ev.end?.toLocaleString(),
          stageName[ev.extendedProps.stage_code] || ''
        ].join('\t');
      }).filter(Boolean);

      const clipboardText = [
        ['Title', 'Room', 'Start', 'End', 'Stage'].join('\t'),
        ...rows
      ].join('\n');

      if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(clipboardText);
      } else {
        fallbackCopy(clipboardText);
      }

      // navigator.clipboard.writeText(clipboardText)
      //   .then(() => alert(`Đã copy ${rows.length} event`));

      return;
    }

    function fallbackCopy(text) {
      const textarea = document.createElement('textarea');
      textarea.value = text;
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand('copy');
      document.body.removeChild(textarea);
    }

    toggleEventSelect(event);
    // if ( clickInfo.jsEvent.ctrlKey) {
    //   setSelectedEvents([{ id: event.id, stage_code: event.extendedProps.stage_code }]); // ghi đề toạn bọ các sự kiện chỉ giử lại sự kiện cuối
    // } else {

    // }

  };
  /// bỏ chọn tất cả sự kiện đã chọn ở select sidebar -->  selectedEvents
  const handleClear = () => {

    const sel = selectoRef.current;
    clearAllEventSelection();

    // 1) Nếu thư viện expose clear trực tiếp
    if (typeof sel?.clear === 'function') {
      sel.clear();
    }
    // 2) Nếu wrapper chứa instance trong trường `selecto` hoặc `instance`
    else if (typeof sel?.selecto?.clear === 'function') {
      sel.selecto.clear();
    } else if (typeof sel?.instance?.clear === 'function') {
      sel.instance.clear();
    }
    // 3) Một phương án khác hay có: setSelectedTargets([])
    else if (typeof sel?.setSelectedTargets === 'function') {
      sel.setSelectedTargets([]);
    }
    // 4) Fallback: remove class selected trên DOM (giao diện) + reset state
    else {
      document.querySelectorAll('.fc-event.selected').forEach(el => el.classList.remove('selected'));
    }

    // Reset react state
    setSelectedEvents([]);
    selectedEventsRef.current = [];
    offlineSp.clearRunning(); // OfflineSp: thanh ĐGSC đang thực thi / chờ XN đang chọn
    setActivePlanMasterIds([]);

    // Tùy: gọi hàm un-highlight
    handleEventUnHightLine?.();
  };

  const handleEventUnHightLine = () => {
    document.querySelectorAll('.fc-event').forEach(el => el.classList.remove('highlight-event', 'highlight-current-event'));
  };

  const hasAnyRoom = (filterStr, userRoomStr) => {
    if (!filterStr || !userRoomStr) return false;

    const filterArr = filterStr
      .split(',')
      .map(r => r.trim());

    return filterArr.includes(userRoomStr.trim());
  };
  //Number(p.stage_code) === 3 &&
  const handleShowLine = (room) => {

    return plan.filter(p =>
      (
        hasAnyRoom(p.permisson_room_filter, room) &&
        Object.values(p.permisson_room || {}).length === 1
      ) ||
      p.required_room_code === room
    )
      .map(p => p.id);
  };

  /// Xử lý Chạy Lịch Tư Động
  let emptyPermission = null;

  const handleAutoSchedualer = () => {

    if (!authorization) return;
    let plansort = plan.sort((a, b) => a.stage_code - b.stage_code);

    const hasEmptyPermission = plansort.some(item => {
      const perm = item.permisson_room
      const isEmptyArray = Array.isArray(perm) && perm.length === 0;

      const matched = (
        item.stage_code >= 3 &&
        item.stage_code <= 7 &&
        isEmptyArray
      );

      if (matched) {
        emptyPermission = item; // 🔹 Ghi ra biến bên ngoài
      }

      return matched; // some() sẽ dừng ngay khi true
    });

    let selectedDates = [...offDays];

    // Tạm ẩn "Sửa lỗi tự động" trong modal; đổi thành true để hiện lại (vẫn chỉ cho userID 1)
    const SHOW_AUTO_FIX = false;

    Swal.fire({
      title: 'Sắp Lịch Tự Động',
      html: `
      <style>
        .asm { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; text-align: left; font-size: 13px; }
        .asm-card { border: 1px solid #e3e6ea; border-radius: 8px; background: #fff; padding: 14px 16px; box-shadow: 0 1px 3px rgba(0,0,0,.06); display: flex; flex-direction: column; gap: 14px; min-width: 0; }
        .asm-title { font-weight: 700; font-size: 14px; color: #1f3b57; border-bottom: 2px solid #3085d6; padding-bottom: 6px; margin: 0; }
        .asm-section { display: flex; flex-direction: column; gap: 6px; }
        .asm-section + .asm-section { border-top: 1px dashed #e3e6ea; padding-top: 12px; }
        .asm-label { font-weight: 600; color: #333; margin: 0; }
        .asm-hint { font-size: 11px; color: #7f8c8d; margin: 0; }
        .asm input.swal2-input, .asm select.swal2-input { margin: 0 !important; width: 100% !important; height: 32px; font-size: 13px; padding: 0 8px; box-shadow: none; }
        .asm-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 32px; }
        .asm-row .asm-label { flex: 1; }
        .asm-row .switch { flex: 0 0 60px; margin: 0 34px 0 48px; }
        .asm-wait { width: 100%; border-collapse: collapse; }
        .asm-wait th { font-weight: 600; font-size: 12px; color: #555; text-align: center; padding: 0 4px 4px; }
        .asm-wait td { padding: 3px 4px; }
        .asm-wait td:first-child { white-space: nowrap; font-weight: 600; color: #333; }
        .asm .sort-option { display: flex; gap: 8px; justify-content: stretch; }
        .asm .sort-option .sort-card { flex: 1; margin: 0; text-align: center; }
        .asm-btns { display: flex; gap: 8px; }
        .asm-btns .btn { flex: 1; font-size: 13px; }
        .asm-warn { color: #c0392b; font-weight: 600; margin: 0; background: #fdecea; border-radius: 6px; padding: 8px 10px; }
      </style>

      <div class="asm">

        <!-- ① Phạm vi sắp lịch -->
        <div class="asm-card">
          <h5 class="asm-title">① Phạm vi sắp lịch</h5>

          <div class="asm-section">
            <label class="asm-label" for="schedule-date">Ngày bắt đầu sắp lịch</label>
            <input id="schedule-date" type="date" class="swal2-input" name="start_date"
                   value="${new Date().toISOString().split('T')[0]}">
          </div>

          <div class="asm-section">
            <label class="asm-label">Kiểu sắp lịch</label>
            <div class="sort-option">
              <label class="sort-card">
                <input type="radio" name="sortType" value="stage" checked>
                <span> Theo Công Đoạn</span>
              </label>
              <label class="sort-card">
                <input type="radio" name="sortType" value="line">
                <span> Theo Line</span>
              </label>
            </div>

            <div id="stepper-container" style="margin-top: 8px;"></div>

            <div id="Stage_line" style="display:none;">
              <label class="asm-label" for="lines">Chọn Line sắp lịch</label>
              <select id="lines" class="swal2-input" name="lines">
                <option value="">-- Chọn Line --</option>
              </select>
            </div>
          </div>

          ${hasEmptyPermission
          ? `<p class="asm-warn">
                ⚠️ Một hoặc nhiều sản phẩm chưa được định mức!<br>
                Bạn cần định mức đầy đủ trước khi chạy Auto Scheduler.
              </p>`
          : ''
        }

          <div class="asm-row" style="display:none;">
            <label class="asm-label" for="work-sunday">Làm Chủ Nhật</label>
            <label class="switch">
              <input id="work-sunday" type="checkbox">
              <span class="slider round"></span>
              <span class="switch-labels"><span class="off">No</span><span class="on">Yes</span></span>
            </label>
          </div>
        </div>

        <!-- ② Ràng buộc -->
        <div class="asm-card">
          <h5 class="asm-title">② Ràng buộc sắp lịch</h5>

          <div class="asm-section">
            <label class="asm-label">Thời gian chờ kết quả kiểm nghiệm (ngày)</label>
            <table class="asm-wait">
              <thead><tr><th></th><th>Lô thẩm định</th><th>Lô thương mại</th></tr></thead>
              <tbody>
                <tr><td>Trộn hoàn tất</td>
                  <td><input type="number" class="swal2-input" value="1"></td>
                  <td><input type="number" class="swal2-input" value="0"></td></tr>
                <tr><td>Định hình</td>
                  <td><input type="number" class="swal2-input" value="5"></td>
                  <td><input type="number" class="swal2-input" value="0"></td></tr>
                <tr><td>Bao phim</td>
                  <td><input type="number" class="swal2-input" value="5"></td>
                  <td><input type="number" class="swal2-input" value="0"></td></tr>
                <tr><td>Đóng gói</td>
                  <td><input type="number" class="swal2-input" value="5"></td>
                  <td><input type="number" class="swal2-input" value="0"></td></tr>
              </tbody>
            </table>
          </div>

          <div class="asm-section">
            <div class="asm-row">
              <label class="asm-label" for="limit_mold_change">Hạn chế xuống khuôn (ĐG)</label>
              <label class="switch">
                <input id="limit_mold_change" type="checkbox" checked>
                <span class="slider round"></span>
                <span class="switch-labels"><span class="off">No</span><span class="on">Yes</span></span>
              </label>
            </div>

            <div class="asm-row" id="mold_tolerance_row">
              <label class="asm-label" for="mold_change_tolerance">Trễ tối đa để giữ khuôn (giờ)</label>
              <input id="mold_change_tolerance" type="number" min="0" step="1" value="72"
                     class="swal2-input" name="mold_change_tolerance" style="flex:0 0 134px;width:134px !important">
            </div>
          </div>

          ${wipControlSectionHtml()}
        </div>

        <!-- ③ Ngày nghỉ & công cụ -->
        <div class="asm-card">
          <h5 class="asm-title">③ Ngày nghỉ & công cụ</h5>

          <div class="asm-section">
            <label class="asm-label" for="calendar-container">Ngày không sắp lịch</label>
            <div id="calendar-container"></div>
          </div>

          <div class="asm-section">
            <label class="asm-label">Phân bổ khuôn Đóng gói + Định hình (Auto)</label>
            <div class="asm-hint" style="font-size: 11px; color: #6c757d; margin: -2px 0 6px;">Gồm lô ĐG và lô ĐH ở phòng có kiểm soát khuôn (S23, S24). Chạy sắp lịch tự động đã tự chọn khuôn rảnh; nút này dùng khi đổi định mức khuôn hoặc kéo thả tay.</div>
            <div class="asm-btns">
              <button type="button" id="btn-allocate-missing" class="btn btn-info" style="color: white;">Bổ sung khuôn thiếu</button>
              <button type="button" id="btn-allocate-all" class="btn btn-warning">Làm mới & Phân bổ</button>
            </div>
          </div>

          <div class="asm-section">
            <label class="asm-label" for="retoreList">Sao lưu / Khôi phục lịch</label>
            <select id="retoreList" class="swal2-input" name="bkc_code">
              <option value="">-- Chọn mã cần khôi phục --</option>
            </select>
            <div class="asm-btns">
              <button type="button" id="btn-backup" class="btn btn-primary">Tạo bản sao lưu</button>
              <button type="button" id="btn-restore" class="btn btn-success">Khôi phục</button>
            </div>
          </div>

          ${(SHOW_AUTO_FIX && userID == 1) ? `
          <div class="asm-section">
            <label class="asm-label" style="color:#c0392b">🔧 Sửa lỗi tự động</label>
            <button type="button" id="btn-optimize-schedule"
              style="background:#27ae60;color:white;border:none;border-radius:6px;padding:10px;text-align:left;cursor:pointer;font-size:12px;line-height:1.5;transition:opacity .2s"
              onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              <div style="font-weight:700;font-size:13px">🚀 Sửa lịch tự động</div>
              <div style="opacity:.9;margin-top:3px">Dồn lịch, điền khoảng trống, tự động sửa các lỗi (đen, chồng chất) theo mốc Pha Chế</div>
            </button>
            <p class="asm-hint">⚠️ Sau khi sửa lỗi, nhấn <b>Đóng</b> rồi nhấn 💾 để lưu.</p>
          </div>
          ` : ''}
          <!--
          <button type="button" id="btn-fix-pass2">🚀 Tối Ưu Hóa (Pass 2): xếp lại lịch ưu tiên tuyệt đối cho các chiến dịch quá hạn biệt trữ</button>
          -->
        </div>

      </div>
      `,

      width: '1440px',
      customClass: { htmlContainer: 'cfg-html-left', title: 'my-swal-title' },
      showCancelButton: true,
      confirmButtonText: 'Chạy',
      cancelButtonText: 'Hủy',
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',

      didOpen: () => {
        // ------------------ Calendar ------------------
        const calendarContainer = document.getElementById("calendar-container");
        const calendarRoot = ReactDOM.createRoot(calendarContainer);

        const CalendarPopup = () => {

          // convert string yyyy-mm-dd -> Date
          const parseToDate = (str) => {
            const [y, m, d] = str.split("-");
            return new Date(y, m - 1, d);
          };

          // convert Date -> yyyy-mm-dd
          const formatDate = (date) => {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, "0");
            const d = String(date.getDate()).padStart(2, "0");
            return `${y}-${m}-${d}`;
          };

          // state hiển thị cho Calendar (Date[])
          const [localDates, setLocalDates] = React.useState(
            offDays.map(parseToDate)
          );

          // Ngày Làm Việc Ngoại Lệ (15/12/2026): chế độ 'skip' = chọn ngày không sắp lịch cho lần chạy này (như cũ);
          // 'work' = bấm ngày nghỉ công ty để đánh dấu / bỏ "phân xưởng đi làm", lưu ngay vào off_days_exception.
          const [mode, setMode] = React.useState('skip');
          const [exList, setExList] = React.useState(offDayExceptions);
          const [note, setNote] = React.useState('');
          const [msg, setMsg] = React.useState(null); // {type: 'ok'|'warn'|'err', text}
          const [busy, setBusy] = React.useState(false);
          const companySet = React.useMemo(() => new Set(companyOffDays), []);
          const exSet = new Set(exList.map(e => e.date));
          const dm = (ds) => `${ds.slice(8, 10)}/${ds.slice(5, 7)}`;

          // PrimeReact Calendar (10.9) đổi tháng đang xem sang phần tử CUỐI của value mỗi khi value đổi
          // → bỏ chọn / lưu đi làm thì lịch nhảy tới ngày nghỉ xa nhất (cuối năm sau). Dựng lại Calendar
          // (đổi key) mở đúng tháng của ngày vừa bấm (ngày bấm luôn thuộc tháng đang xem: selectOtherMonths=false).
          const [calView, setCalView] = React.useState({ key: 0, date: undefined });

          const applySelected = (dates, clickedDs) => {
            const selected = dates.map(formatDate);
            setLocalDates(dates);
            setOffDays(selected);
            selectedDates = selected;
            if (clickedDs) setCalView(v => ({ key: v.key + 1, date: parseToDate(clickedDs) }));
          };

          const toggleException = async (ds) => {
            if (!companySet.has(ds) && !exSet.has(ds)) {
              setMsg({ type: 'warn', text: `${dm(ds)} không phải ngày nghỉ công ty: chỉ đánh dấu đi làm cho ngày nghỉ công ty (chấm đỏ).` });
              return;
            }
            const working = !exSet.has(ds);
            setBusy(true);
            setMsg(null);
            try {
              const { data } = await axios.post('/materData/offDaysException/toggle', {
                off_date: ds,
                deparment_code: production,
                working: working ? 1 : 0,
                note: working ? (note.trim() || null) : null,
              });
              const nextEx = working
                ? [...exList.filter(e => e.date !== ds), { date: ds, note: data.note ?? null, created_by: data.created_by ?? null }]
                  .sort((a, b) => a.date.localeCompare(b.date))
                : exList.filter(e => e.date !== ds);
              setExList(nextEx);
              setOffDayExceptions(nextEx);
              // Đi làm → bỏ khỏi "ngày không sắp lịch"; bỏ đi làm → lại là ngày nghỉ
              const keep = localDates.map(formatDate).filter(d => d !== ds);
              if (!working) keep.push(ds);
              applySelected(keep.sort().map(parseToDate), ds);
              setMsg({ type: 'ok', text: working ? `Đã lưu: ${production} đi làm ${dm(ds)}.` : `Đã bỏ: ${production} nghỉ ${dm(ds)} theo lịch công ty.` });
            } catch (err) {
              setMsg({ type: 'err', text: err.response?.data?.message || 'Không lưu được Ngày Làm Việc Ngoại Lệ.' });
            } finally {
              setBusy(false);
            }
          };

          const handleChange = (e) => {
            const dates = e.value || [];
            // Ngày vừa bấm (thêm hoặc bỏ chọn)
            const before = new Set(localDates.map(formatDate));
            const after = new Set(dates.map(formatDate));
            const clicked = [...after].find(d => !before.has(d)) ?? [...before].find(d => !after.has(d));
            if (mode === 'work') {
              // Không đổi lựa chọn trực tiếp: lưu đi làm / bỏ đi làm
              if (clicked && !busy) toggleException(clicked);
              return;
            }
            applySelected(dates, clicked);
          };

          const dateTemplate = (d) => {
            const ds = `${d.year}-${String(d.month + 1).padStart(2, '0')}-${String(d.day).padStart(2, '0')}`;
            if (exSet.has(ds)) {
              const ex = exList.find(x => x.date === ds);
              return <span className="asm-day-work" title={`${production} đi làm (Ngày Làm Việc Ngoại Lệ)${ex?.note ? ': ' + ex.note : ''}`}>{d.day}</span>;
            }
            if (companySet.has(ds)) {
              return <span className="asm-day-off" title="Ngày nghỉ công ty">{d.day}</span>;
            }
            return d.day;
          };

          return (
            <div className="asm-offdays">
              {canEditOffDayException && (
                <div className="asm-offmode">
                  <button type="button" className={mode === 'skip' ? 'active' : ''} onClick={() => { setMode('skip'); setMsg(null); }}>
                    Chọn cho lần chạy này
                  </button>
                  <button type="button" className={mode === 'work' ? 'active work' : ''} onClick={() => { setMode('work'); setMsg(null); }}>
                    {production} đi làm (lưu)
                  </button>
                </div>
              )}
              {mode === 'work' && (
                <>
                  <div className="asm-hint">
                    Bấm ngày nghỉ công ty (chấm đỏ) để đánh dấu <b>{production} đi làm</b>, bấm lại ngày xanh để bỏ.
                    Lưu ngay vào Dữ Liệu Gốc › Ngày Làm Việc Ngoại Lệ; phân xưởng khác vẫn nghỉ.
                  </div>
                  <input className="swal2-input" placeholder="Lý do (không bắt buộc), vd: làm bù" value={note}
                    onChange={(e) => setNote(e.target.value)} maxLength={255} />
                </>
              )}
              <div className={`card flex justify-content-center${mode === 'work' ? ' asm-cal-work' : ''}`}>
                <Calendar
                  key={calView.key}
                  viewDate={calView.date}
                  value={localDates}
                  onChange={handleChange}
                  selectionMode="multiple"
                  inline
                  readOnlyInput
                  disabled={busy}
                  dateTemplate={dateTemplate}
                />
              </div>
              <div className="asm-legend">
                <span><i className="asm-dot off"></i>Ngày nghỉ công ty</span>
                <span><i className="asm-dot work"></i>{production} đi làm</span>
              </div>
              {exList.length > 0 && (
                <div className="asm-hint">
                  {production} đi làm: {exList.map(e => dm(e.date) + (e.note ? ` (${e.note})` : '')).join(', ')}
                </div>
              )}
              {msg && <div className={`asm-offmsg ${msg.type}`}>{msg.text}</div>}
            </div>
          );
        };
        calendarRoot.render(<CalendarPopup />);

        // ------------------ Stepper ------------------
        const stepperContainer = document.getElementById("stepper-container");
        if (stepperContainer) {
          const stepperRoot = createRoot(stepperContainer);

          const StepperPopup = () => {
            const [selected, setSelected] = React.useState(null);

            const getClass = (value) =>
              `border-2 border-dashed surface-border border-round surface-ground flex justify-content-center align-items-center h-12rem fs-4 cursor-pointer ${selected === value ? "bg-primary text-white" : ""
              }`;

            return (
              <Stepper style={{ width: "100%" }}>
                {(emptyPermission == null || emptyPermission.stage_code >= 4) && (
                  <StepperPanel header="PC" >
                    <div className="flex flex-column h-12rem" >
                      <div
                        className={getClass("Pha Chế")}>
                        Pha Chế
                      </div>
                    </div>
                  </StepperPanel>)}

                {(emptyPermission == null || emptyPermission.stage_code >= 5) && (
                  <StepperPanel header="THT" readOnlyInput>
                    <div className="flex flex-column h-12rem">
                      <div
                        className={getClass("THT")}
                      >
                        Pha Chế ➡ Trộn Hoàn Tất
                      </div>
                    </div>
                  </StepperPanel>)}
                {(emptyPermission == null || emptyPermission.stage_code >= 6) && (
                  <StepperPanel header="ĐH">
                    <div className="flex flex-column h-12rem">
                      <div
                        className={getClass("ĐH")}

                      >
                        Pha Chế ➡ Định Hình
                      </div>
                    </div>
                  </StepperPanel>)}
                {(emptyPermission == null || emptyPermission.stage_code >= 7) && (
                  <StepperPanel header="BP" disabled={true}>
                    <div className="flex flex-column h-12rem">
                      <div
                        className={getClass("BP")}

                      >
                        Pha Chế ➡ Bao Phim
                      </div>
                    </div>
                  </StepperPanel>)}
                {(emptyPermission == null || emptyPermission.stage_code >= 8) && (
                  <StepperPanel header="ĐG">
                    <div className="flex flex-column h-12rem">
                      <div
                        className={getClass("ĐG")}

                      >
                        Pha Chế ➡ Đóng Gói
                      </div>
                    </div>
                  </StepperPanel>)}


                {(emptyPermission == null || emptyPermission.stage_code >= 7) && (
                  <StepperPanel header="CNL">
                    <div className="flex flex-column h-12rem">
                      <div
                        className={getClass("CNL")}
                      >
                        Cân NL ➡ Cân NL Khác
                      </div>
                    </div>
                  </StepperPanel>)}

              </Stepper>
            );
          };

          stepperRoot.render(<StepperPopup />);
        }

        // ------------------ Disable Confirm if missing permission ------------------
        if (emptyPermission != null && emptyPermission.stage_code < 4) {
          const confirmBtn = Swal.getConfirmButton();
          confirmBtn.disabled = false;
          confirmBtn.style.opacity = "0.5";
          confirmBtn.style.cursor = "not-allowed";
        }

        const radios = document.querySelectorAll('input[name="sortType"]');
        const lineWrap = document.getElementById('Stage_line');
        const stageWrap = document.getElementById('stepper-container');

        radios.forEach(radio => {
          radio.addEventListener('change', () => {
            stageWrap.style.display =
              radio.value === 'line' && radio.checked
                ? 'none'
                : 'block';

            lineWrap.style.display =
              radio.value === 'line' && radio.checked
                ? 'block'
                : 'none';
          });
        });

        // Chỉ hiện ô ngưỡng trễ khi bật "hạn chế xuống khuôn"
        const limitMoldEl = document.getElementById('limit_mold_change');
        const toleranceRow = document.getElementById('mold_tolerance_row');

        limitMoldEl?.addEventListener('change', () => {
          toleranceRow.style.display = limitMoldEl.checked ? '' : 'none';
        });

        // Plugin Kiểm soát tồn BTP: nạp Max đã lưu của phân xưởng
        initWipControl();


        // ------------- Thêm soure cho Lines ------------- //
        const linesSelect = document.getElementById("lines");
        if (allLines && allLines?.length) {
          allLines.forEach(r => {
            const opt = document.createElement("option");
            opt.value = r.code;
            opt.textContent = r.code + " - " + r.name;
            linesSelect.appendChild(opt);
          });
        }

        // ------------- Thêm soure cho Phục hồi ------------- //
        const retoreList = document.getElementById("retoreList");
        if (bkcCode && bkcCode?.length) {
          bkcCode.forEach(r => {
            const opt = document.createElement("option");
            opt.value = r.bkc_code;
            opt.textContent = r.bkc_code;
            retoreList.appendChild(opt);
          });
        }

        // ================= Allocate Mold =================
        const btnAllocateMissing = document.getElementById('btn-allocate-missing');
        const btnAllocateAll = document.getElementById('btn-allocate-all');

        const handleAllocate = (type) => {
          Swal.fire({
            title: 'Đang kiểm tra dữ liệu...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
          });

          // 1. Kiểm tra xem có sản phẩm nào thiếu định mức khuôn không
          axios.post('/Schedual/checkMissingMoldQuotas', { type })
            .then(res => {
              const missing = res.data.missing || [];

              if (missing.length > 0) {
                // Hiển thị modal cảnh báo
                let htmlList = missing.map(m => `<li>${m}</li>`).join('');
                Swal.fire({
                  title: 'Cảnh báo: Thiếu Định Mức Khuôn!',
                  html: `
                    <div style="text-align: left; font-size: 14px; margin-bottom: 10px;">
                      Các sản phẩm sau chưa được thiết lập khuôn tương thích trong hệ thống. Nếu tiếp tục, chúng sẽ bị bỏ qua:
                    </div>
                    <ul style="text-align: left; font-size: 13px; max-height: 200px; overflow-y: auto; background: #f8d7da; color: #721c24; padding: 10px 20px; border-radius: 5px;">
                      ${htmlList}
                    </ul>
                  `,
                  icon: 'warning',
                  showCancelButton: true,
                  confirmButtonText: 'Vẫn tiếp tục phân bổ',
                  cancelButtonText: 'Hủy',
                  confirmButtonColor: '#e0a800',
                  cancelButtonColor: '#6c757d',
                }).then((r) => {
                  if (r.isConfirmed) {
                    proceedAllocate(type);
                  }
                });
              } else {
                // Nếu không có lỗi, tiến hành phân bổ ngay
                proceedAllocate(type);
              }
            })
            .catch(err => {
              Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: err.response?.data?.message || 'Lỗi khi kiểm tra định mức khuôn.'
              });
            });
        };

        const proceedAllocate = (type) => {
          Swal.fire({
            title: 'Đang phân bổ khuôn...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
          });

          axios.post('/Schedual/autoAllocateMold', { type })
            .then(res => {
              // Còn lô không có khuôn rảnh thì giữ thông báo để người dùng đọc
              const unallocated = res.data.unallocated || 0;
              Swal.fire({
                icon: unallocated > 0 ? 'warning' : 'success',
                title: unallocated > 0 ? 'Phân bổ chưa đủ' : 'Thành công',
                text: res.data.message,
                ...(unallocated > 0 ? {} : { timer: 2500, showConfirmButton: false })
              });
              setLoading(v => !v); // reload calendar
            })
            .catch(err => {
              Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: err.response?.data?.message || err.message
              });
            });
        };

        if (btnAllocateMissing) {
          btnAllocateMissing.addEventListener('click', () => handleAllocate('missing'));
        }
        if (btnAllocateAll) {
          btnAllocateAll.addEventListener('click', () => {
            Swal.fire({
              title: 'Xác nhận?',
              text: 'Thao tác này sẽ xóa toàn bộ phân bổ cũ của các lô chưa bắt đầu và phân bổ lại từ đầu!',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Đồng ý',
              cancelButtonText: 'Hủy'
            }).then(r => {
              if (r.isConfirmed) handleAllocate('all');
            });
          });
        }

        // ================= Backup =================
        const btnBackup = document.getElementById('btn-backup');
        const bkcSelect = document.getElementById('retoreList');

        if (btnBackup) {
          btnBackup.addEventListener('click', () => {

            Swal.fire({
              title: 'Đang tạo bản sao lưu...',
              allowOutsideClick: false,
              didOpen: () => Swal.showLoading()
            });

            axios.post('/Schedual/backup_schedualer')
              .then(res => {

                const opt = document.createElement('option');
                opt.value = res.data.bkcCode;
                opt.textContent = res.data.bkcCode;
                opt.selected = true;
                bkcSelect.appendChild(opt);

                Swal.fire({
                  icon: 'success',
                  title: 'Đã sao lưu',
                  timer: 1500,
                  showConfirmButton: false
                });
              })
              .catch(err => {
                Swal.fire({
                  icon: 'error',
                  title: 'Lỗi sao lưu',
                  text: err.response?.data?.message || err.message
                });
              });


          });
        }

        // ================= Restore =================
        const btnRestore = document.getElementById('btn-restore');

        if (btnRestore) {
          btnRestore.addEventListener('click', () => {
            const bkcCode = bkcSelect.value;

            if (!bkcCode) {
              Swal.fire('Vui lòng chọn mã sao lưu!');
              return;
            }

            Swal.fire({
              title: 'Xác nhận khôi phục?',
              text: `Khôi phục theo mã: ${bkcCode}`,
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Khôi phục'
            }).then(r => {
              if (!r.isConfirmed) return;

              Swal.fire({
                title: 'Đang khôi phục...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
              });

              axios.post('/Schedual/restore_schedualer', { bkc_code: bkcCode })
                .then((res) => {
                  const { affected = 0, skipped_running: running = 0, reroute = {} } = res.data || {};
                  Swal.fire({
                    icon: reroute.errors || reroute.pending ? 'warning' : 'success',
                    title: 'Khôi phục thành công',
                    html: [
                      `Đã đổi lịch <b>${affected}</b> lô.`,
                      running ? `Giữ nguyên <b>${running}</b> lô đã Nhận phòng.` : '',
                      reroute.shifted ? `Đẩy lui <b>${reroute.shifted}</b> lô ở <b>${reroute.rooms}</b> phòng đang mở.` : '',
                      reroute.errors || reroute.pending
                        ? `Còn <b>${(reroute.errors || 0) + (reroute.pending || 0)}</b> phòng đang mở chưa xếp lại, lệnh quét tự động sẽ làm nốt trong khoảng 15 phút.` : '',
                    ].filter(Boolean).join('<br>'),
                  });

                  setLoading(v => !v); // reload calendar
                })
                .catch(err => {
                  Swal.fire({
                    icon: 'error',
                    title: 'Khôi phục thất bại',
                    text: err.response?.data?.message || err.message
                  });
                });

            });
          });
        }

        // ================= Sửa lỗi tự động =================
        const btnOptimizeSchedule = document.getElementById('btn-optimize-schedule');
        if (btnOptimizeSchedule) {
          btnOptimizeSchedule.addEventListener('click', () => {
            Swal.close();
            setTimeout(() => handleOptimizeSchedule(), 200);
          });
        }

        const btnFixPass2 = document.getElementById('btn-fix-pass2');
        if (btnFixPass2) {
          btnFixPass2.addEventListener('click', () => {
            Swal.close();
            setTimeout(() => {
              Swal.fire({
                title: 'Đang chạy Pass 2...',
                text: 'Vui lòng chờ trong giây lát',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading(),
              });

              const { activeStart, activeEnd } = calendarRef.current?.getApi().view;

              axios.post('/Schedual/scheduleAllPass2', {
                startDate: toLocalISOString(activeStart),
                endDate: toLocalISOString(activeEnd),
              }, { timeout: 1200000 }).then(res => {
                let data = res.data;
                if (data && data.success === false) {
                  Swal.fire('Thông báo', data.message, 'info');
                  setLoading(!loading);
                  return;
                }
                Swal.fire({
                  icon: 'success',
                  title: 'Hoàn Thành Pass 2',
                  timer: 1000,
                  showConfirmButton: false,
                });
                setLoading(!loading);
              }).catch(err => {
                Swal.fire('Lỗi Pass 2', err.response?.data?.message || err.message, 'error');
                setLoading(!loading);
              });
            }, 200);
          });
        }
      }
      ,
      preConfirm: () => {

        if (emptyPermission != null && emptyPermission.stage_code < 4) {
          Swal.showValidationMessage('Vui lòng định mức đầy đủ ít nhất một công đoạn trước khi sắp lịch tự động!');
          return false;
        }

        const formValues = {};
        document.querySelectorAll('.swal2-input').forEach(input => {
          formValues[input.name] = input.value;
        });
        // Đã bỏ ô lý do: lịch sử thay đổi ghi lý do mặc định
        formValues.reason = 'Lập Lịch Tự Động';

        const activeStep = document.querySelector('li[data-p-active="true"]');
        const activeStepText = activeStep ? activeStep.querySelector('span.p-stepper-title')?.textContent : null;


        const workSunday = document.getElementById('work-sunday');
        formValues.work_sunday = workSunday.checked;

        // Thứ tự công đoạn ĐH → ĐG luôn theo công đoạn trước (CĐT)
        formValues.prev_orderBy = true;

        const limitMoldChange = document.getElementById('limit_mold_change');
        formValues.limit_mold_change = limitMoldChange?.checked ?? false;
        formValues.mold_change_tolerance =
          Number(document.getElementById('mold_change_tolerance')?.value ?? 72) || 0;

        const runType = document.querySelector('input[name="sortType"]:checked')?.value;
        formValues.runType = runType;

        formValues.selectedDates = selectedDates;
        formValues.selectedStep = activeStepText ?? "PC";

        formValues.wip_control = collectWipControl();

        if (!formValues.start_date) {
          Swal.showValidationMessage('Vui lòng chọn ngày!');
          return false;
        }
        return formValues;
      },
      willClose: () => {
        const workSunday = document.getElementById('work-sunday')?.checked ?? false;
        setWorkingSunday(workSunday);
      }

    })
      .then((result) => {
        if (result.isConfirmed) {
          Swal.fire({
            title: 'Đang chạy Auto Scheduler...',
            text: 'Vui lòng chờ trong giây lát',
            allowOutsideClick: false,
            didOpen: () => {
              Swal.showLoading();
            },
          });

          const { activeStart, activeEnd } = calendarRef.current?.getApi().view;

          const endpoint = result.value.runType === 'simulate' && result.value.selectedStep != 'CNL' ? '/Schedual/simulateScheduleAll' : '/Schedual/scheduleAll';

          axios.post(endpoint, {
            ...result.value,
            startDate: toLocalISOString(activeStart),
            endDate: toLocalISOString(activeEnd),
            stage_plan_ids: handleShowLine(result.value['lines']),
            room_code: result.value['lines']

          }, { timeout: 1200000 })
            .then(res => {
              let data = res.data;
              if (typeof data === "string") {
                data = data.replace(/^<!--.*?-->/, "").trim();
                data = JSON.parse(data);
              }

              // Plugin Kiểm soát tồn BTP: có Max thì đo tồn và lùi lô vượt Max ngay sau khi sắp lịch
              if (hasWipLimits(result.value.wip_control) && result.value.runType !== 'line' && result.value.selectedStep !== 'CNL' && endpoint === '/Schedual/scheduleAll') {
                runWipControl({
                  ...result.value,
                  startDate: toLocalISOString(activeStart),
                  endDate: toLocalISOString(activeEnd),
                }).finally(() => setLoading(v => !v));
                return;
              }

              // Lô vẫn bắt đầu sau Ngày HH NL chính / HH BB sau khi đã chen lịch theo hạn,
              // và lịch BT-HC-TI đã dời vì chiến dịch xếp đè lên
              const hardLate = data?.hard_deadline?.late ?? [];
              const maintShifted = data?.maintenance_shifted ?? [];
              const spPushed = data?.secondary_warnings ?? []; // ĐGTC Offline tự đẩy lùi theo ĐGSC (14/12/2026)
              const printWarns = data?.print_warnings ?? []; // In Bao Bì chưa xếp được trước ĐGSC 1 → 7 ngày (28/12/2026)
              if (hardLate.length || maintShifted.length || spPushed.length || printWarns.length) {
                const fmt = (d) => d ? d.substring(0, 10).split('-').reverse().join('/') : '';
                const fmtTime = (d) => d ? `${d.substring(8, 10)}/${d.substring(5, 7)} ${d.substring(11, 16)}` : '';
                Swal.fire({
                  icon: hardLate.length || printWarns.length ? 'warning' : 'info',
                  title: hardLate.length ? 'Còn lô vi phạm hạn NL/BB' : 'Hoàn Thành Sắp Lịch',
                  width: 760,
                  html: `<div style="text-align:left;font-size:14px;max-height:60vh;overflow:auto">
                    ${hardLate.map(l => `<div>• Lô <b>${l.batch}</b>: ${l.rule} ${fmt(l.deadline)}, bắt đầu ${l.stage_code === 3 ? 'PC' : 'ĐG'} ${fmt(l.start)}
                      ${l.avoidable ? '' : ' <i>(hạn sớm hơn ngày sớm nhất lô được chạy, không thể đáp ứng)</i>'}</div>`).join('')}
                    ${maintShifted.length ? `<div style="margin-top:${hardLate.length ? 10 : 0}px"><b>Lịch BT-HC-TI bị chiến dịch xếp đè / trễ hạn BT:</b></div>
                      ${maintShifted.map(m => `<div>• ${m.room} – ${m.title} ${m.to === m.from ? `giữ ${fmtTime(m.from)}` : `${fmtTime(m.from)} → <b>${fmtTime(m.to)}</b>`}${m.to < m.from ? ' (dời sớm để kịp hạn)' : ''}
                        ${m.late ? ` <b style="color:#c0392b">– trễ hạn BT ${fmt(m.due)}, không còn khe trống kịp hạn</b>` : ''}</div>`).join('')}` : ''}
                    ${spPushed.length ? `<div style="margin-top:${hardLate.length || maintShifted.length ? 10 : 0}px"><b>ĐGTC Offline tự đẩy lùi theo ĐGSC:</b></div>
                      ${spPushed.map(w => `<div>• ${String(w).replace(/</g, '&lt;')}</div>`).join('')}` : ''}
                    ${printWarns.length ? `<div style="margin-top:${hardLate.length || maintShifted.length || spPushed.length ? 10 : 0}px"><b>In Bao Bì cần xem lại (phải in xong trước ĐGSC ít nhất 1 ngày):</b></div>
                      ${printWarns.map(w => `<div>• ${String(w).replace(/</g, '&lt;')}</div>`).join('')}` : ''}
                  </div>`,
                });
                setLoading(!loading);
                return;
              }

              Swal.fire({
                icon: 'success',
                title: 'Hoàn Thành Sắp Lịch',
                timer: 1000,
                showConfirmButton: false,
              });
              setLoading(!loading);
            })
            .catch(err => {

              setLoading(!loading)
              console.error("ScheduleAll error:", err.response?.data || err.message);
              // 423: phân xưởng đang có người khác chạy sắp lịch tự động
              if (err.response?.status === 423) {
                Swal.fire('Đang sắp lịch', err.response.data?.message, 'warning');
              }
            });
        }
      });
  };


  const handleDeleteAllScheduale = () => {
    if (!authorization) return;

    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;

    Swal.fire({
      width: '700px',
      title: 'Bạn có chắc muốn xóa toàn bộ lịch?',
      html: `
        <div class="cfg-wrapper">
          <div class="cfg-card">

            <div class="cfg-row">
              <div class="cfg-col">
                <label class="cfg-label" for="schedule-date">Xóa Lịch Từ Ngày:</label>
                <input id="schedule-date" type="date"
                        class="swal2-input cfg-input cfg-input--half" name="start_date"
                        value="${new Date().toISOString().split('T')[0]}">
              </div>
            </div>

            <div class="cfg-row">
              <!-- 🔘 Chọn chế độ xóa -->
              <div style="margin-bottom: 15px;">
                <label><b>Chọn chế độ xóa:</b></label><br>
                <label><input type="radio" name="deleteMode" value="step" checked> Xóa theo công đoạn</label>
                &nbsp;&nbsp;
                <label><input type="radio" name="deleteMode" value="resource"> Xóa theo phòng SX</label>
              </div>

              <!-- ✅ Stepper -->
              <div id="stepper-container" style="margin-top: 15px;"></div>

              <!-- ✅ Resource Dropdown -->
              <div id="resource-container" style="margin-top:20px; display:none; text-align:center;">
                <label for="resource-select" style="display:block; margin-bottom:5px;">Chọn Nguồn (Resource):</label>
                <select 
                  id="resource-select" 
                  class="swal2-select" 
                  style="width:90%; max-width:600px; padding:5px; margin:auto; display:block;">
                  <option value="">-- Tất cả --</option>
                </select>
              </div>
            </div>
          </div>
        </div>
      `,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Xóa',
      cancelButtonText: 'Hủy',
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',

      didOpen: () => {

        // ------------------ Stepper ------------------
        const stepperContainer = document.getElementById("stepper-container");

        if (stepperContainer) {
          const stepperRoot = createRoot(stepperContainer);
          const StepperPopup = () => {
            const [selected, setSelected] = React.useState(null);

            const getClass = (value) =>
              `border-2 border-dashed surface-border border-round surface-ground flex justify-content-center align-items-center h-12rem fs-4 cursor-pointer ${selected === value ? "bg-primary text-white" : ""}`;

            return (
              <Stepper style={{ width: "100%" }}>
                <StepperPanel header="PC">
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("Pha Chế")}>Pha Chế ➡ Đóng Gói</div>
                  </div>
                </StepperPanel>
                <StepperPanel header="THT">
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("THT")}>Trộn Hoàn Tất ➡ Đóng Gói</div>
                  </div>
                </StepperPanel>
                <StepperPanel header="ĐH">
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("ĐH")}>Định Hình ➡ Đóng Gói</div>
                  </div>
                </StepperPanel>
                <StepperPanel header="BP" disabled={true}>
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("BP")}>Bao Phim ➡ Đóng Gói</div>
                  </div>
                </StepperPanel>
                <StepperPanel header="ĐG">
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("ĐG")}>Đóng Gói</div>
                  </div>
                </StepperPanel>

                <StepperPanel header="CNL">
                  <div className="flex flex-column h-12rem">
                    <div className={getClass("CNL")}>Cân</div>
                  </div>
                </StepperPanel>


              </Stepper>
            );
          };

          stepperRoot.render(<StepperPopup />);
        }

        // ✅ Thêm resource options
        const resourceSelect = document.getElementById("resource-select");
        if (resourceSelect && resources?.length) {
          resources.forEach(r => {
            const opt = document.createElement("option");
            opt.value = r.id;
            opt.textContent = r.title ?? r.name ?? `Resource ${r.id}`;
            resourceSelect.appendChild(opt);
          });
        }

        // ✅ Toggle giữa 2 chế độ
        const radios = document.querySelectorAll('input[name="deleteMode"]');
        const stepperDiv = document.getElementById("stepper-container");
        const resourceDiv = document.getElementById("resource-container");

        radios.forEach(r => {
          r.addEventListener("change", e => {
            if (e.target.value === "step") {
              stepperDiv.style.display = "block";
              resourceDiv.style.display = "none";
            } else {
              stepperDiv.style.display = "none";
              resourceDiv.style.display = "block";
            }
          });
        });
      },

      preConfirm: () => {
        // Lấy giá trị deleteMode trước
        const deleteMode = document.querySelector('input[name="deleteMode"]:checked')?.value;

        // Tạo object formValues ban đầu
        const formValues = { mode: deleteMode };

        // Lấy các input từ Swal (nếu có)
        document.querySelectorAll('.swal2-input').forEach(input => {
          formValues[input.name] = input.value;
        });

        // Nếu chọn xóa theo step
        if (deleteMode === "step") {
          const activeStep = document.querySelector('li[data-p-active="true"]');
          const activeStepText = activeStep
            ? activeStep.querySelector('span.p-stepper-title')?.textContent
            : null;
          formValues.selectedStep = activeStepText ?? "PC";
        }

        // Nếu chọn xóa theo resource
        if (deleteMode === "resource") {
          const resourceSelect = document.getElementById("resource-select");
          formValues.resourceId = resourceSelect?.value || null;
        }

        return formValues;
      }


    }).then((result) => {
      if (!result.isConfirmed) return;

      Swal.fire({
        title: "Đang tải...",
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading(),
      });

      axios.put('/Schedual/deActiveAll', {
        ...result.value,
        startDate: toLocalISOString(activeStart),
        endDate: toLocalISOString(activeEnd),

      })
        .then(res => {
          let data = res.data;
          if (typeof data === "string") {
            data = data.replace(/^<!--.*?-->/, "").trim();
            data = JSON.parse(data);
          }

          setLoading(!loading);
          Swal.close();

          showDeleteResult(data);
        })
        .catch(err => {
          Swal.close();
          Swal.fire({
            icon: 'error',
            title: 'Xóa lịch thất bại',
            text: 'Vui lòng thử lại sau.',
            timer: 1500
          });
          console.error("API error:", err.response?.data || err.message);
        });
    });
  };

  // Kết quả xóa lịch: server giữ nguyên lịch đang thực thi (đã Nhận phòng) / đã hoàn thành → báo cho người dùng
  const showDeleteResult = (data) => {
    if (data?.kept_message) {
      Swal.fire({
        icon: 'info',
        title: 'Đã xóa lịch',
        text: data.kept_message,
        confirmButtonText: 'Đã hiểu',
      });
      return;
    }
    Swal.fire({
      icon: 'success',
      title: 'Đã xóa lịch thành công',
      showConfirmButton: false,
      timer: 1500
    });
  };

  /// Xử lý xoa các lịch được chọn

  const handleDeleteScheduale = (e) => {

    if (!authorization) { return };
    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;
    if (!selectedEvents || selectedEvents.length === 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Chọn Lịch Cần Xóa',
        showConfirmButton: false,
        timer: 1000
      });
      return; // Dừng hàm ở đây
    }
    if (weighOnly && selectedEvents.some(ev => {
      const evApi = calendarRef.current?.getApi().getEventById(ev.id);
      return !inWeighScope(ev.stage_code, evApi?.getResources?.()[0]?.extendedProps?.stage_code, !!evApi?.extendedProps?.offline_sp);
    })) {
      Swal.fire({ icon: 'warning', title: scopeMsg, text: 'Bỏ chọn các lịch khác rồi xoá lại.' });
      return;
    }
    e.stopPropagation();
    Swal.fire({
      title: 'Bạn có chắc muốn xóa lịch này?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Xóa',
      cancelButtonText: 'Hủy',
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',

    }).then((result) => {
      if (result.isConfirmed) {
        axios.put('/Schedual/deActive', {
          ids: selectedEvents,
          startDate: toLocalISOString(activeStart),
          endDate: toLocalISOString(activeEnd)
        })
          .then((res) => {
            let data = res.data;
            if (typeof data === "string") {
              data = data.replace(/^<!--.*?-->/, "").trim();
              data = JSON.parse(data);
            }
            setEvents(data.events);
            setSumBatchByStage(data.sumBatchByStage);
            setPlan(data.plan);

            showDeleteResult(data);
          })

          .catch((error) => {
            Swal.fire({
              icon: 'error',
              title: 'Xóa lịch thất bại',
              text: error.response?.data?.message || 'Vui lòng thử lại sau.',
            });
            console.error("API error:", error.response?.data || error.message);
          });
      }
      setSelectedEvents([]);
      selectedEventsRef.current = [];
      clearAllEventSelection();
    });
  }

  /// Khung thời gian tuỳ chọn: Từ ngày – Đến ngày (tính cả ngày cuối), tối đa 3 tháng
  const handleCustomRange = async () => {
    const api = calendarRef.current?.getApi();
    if (!api) return;
    const fmt = (d) => moment(d).format('YYYY-MM-DD');
    const { activeStart, activeEnd } = api.view;
    const defStart = fmt(activeStart);
    const defEnd = fmt(moment(activeEnd).subtract(1, 'day'));

    const { value } = await Swal.fire({
      title: 'Chọn khung thời gian',
      html: `
        <div style="display:flex; gap:12px; justify-content:center; align-items:end; flex-wrap:wrap;">
          <label style="text-align:left; font-size:14px;">Từ ngày<br/>
            <input type="date" id="cr-start" name="cr-start" class="swal2-input" style="margin:4px 0 0; width:180px;" value="${defStart}">
          </label>
          <label style="text-align:left; font-size:14px;">Đến ngày<br/>
            <input type="date" id="cr-end" name="cr-end" class="swal2-input" style="margin:4px 0 0; width:180px;" value="${defEnd}">
          </label>
        </div>
        <div style="margin-top:8px; font-size:12px; color:#666;">Tối đa 3 tháng</div>
      `,
      showCancelButton: true,
      confirmButtonText: 'Xem',
      cancelButtonText: 'Hủy',
      focusConfirm: false,
      preConfirm: () => {
        const s = document.getElementById('cr-start').value;
        const e = document.getElementById('cr-end').value;
        if (!s || !e) { Swal.showValidationMessage('Chọn đủ Từ ngày và Đến ngày'); return false; }
        const ms = moment(s, 'YYYY-MM-DD');
        const me = moment(e, 'YYYY-MM-DD');
        if (me.isBefore(ms)) { Swal.showValidationMessage('Đến ngày phải sau hoặc bằng Từ ngày'); return false; }
        if (me.isAfter(ms.clone().add(3, 'months').subtract(1, 'day'))) {
          Swal.showValidationMessage('Khoảng thời gian không được quá 3 tháng'); return false;
        }
        return { start: ms.toDate(), end: me.clone().add(1, 'day').toDate() };
      },
    });
    if (!value) return;

    const cur = api.view.type;
    const viewType = cur.startsWith('resourceTimelineCustom') ? cur : 'resourceTimelineCustom';
    if (viewType === 'resourceTimelineCustom' && !cur.startsWith('resourceTimelineCustom')) setSlotIndex(0);
    await handleViewChange(viewType, 'range', value);
  };

  /// Xử lý độ chia thời gian nhỏ nhất
  const toggleSlotDuration = () => {
    const calendarApi = calendarRef.current?.getApi();
    var currentView = calendarApi.view.type;


    setSlotIndex((prevIndex) => {
      if (currentView.includes("Week")) {

        const nextIndex = (prevIndex + 1) % slotViewWeeks.length;
        calendarApi.changeView(slotViewWeeks[nextIndex]);
        return nextIndex;
      } else if (currentView.includes("Month")) {
        const nextIndex = (prevIndex + 1) % slotViewMonths.length;
        calendarApi.changeView(slotViewMonths[nextIndex]);
        return nextIndex;
      } else if (currentView.includes("Quarter")) {
        const nextIndex = (prevIndex + 1) % slotViewQuarters.length;
        calendarApi.changeView(slotViewQuarters[nextIndex]);
        return nextIndex;
      } else if (currentView.includes("Custom")) {
        // Khoảng tuỳ chọn: đổi độ chia nhưng giữ nguyên khoảng ngày đang xem
        const { activeStart, activeEnd } = calendarApi.view;
        const nextIndex = (prevIndex + 1) % slotViewCustoms.length;
        calendarApi.changeView(slotViewCustoms[nextIndex], { start: activeStart, end: activeEnd });
        return nextIndex;
      }
      return prevIndex;
    });
  };

  /// Xử lý format số thập phân
  const formatNumberWithComma = (x) => {
    if (x == null) return "0";
    return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }

  const finisedEvent = (dropInfo, draggedEvent) => {

    if (isRoomWipRow(dropInfo.resource)) return false; // RoomWip (thử nghiệm): dòng con chỉ để xem

    if (draggedEvent._def.ui.backgroundColor == "#002af9ff" || draggedEvent._def.extendedProps.stage_code == 8) {
      return false;
    }

    // Weighing Scheduler: chỉ kéo lịch cân / Sự Kiện Khác ở phòng cân, chỉ thả vào phòng cân. Thả từ danh sách KHSX
    // thì sự kiện chưa có stage_code, chỉ có rows (các dòng đang tick) - handleEventReceive kiểm tra lại và báo lý do.
    if (weighOnly) {
      if (!Array.isArray(draggedEvent.extendedProps?.rows) && !eventInWeighScope(draggedEvent)) return false;
      const roomStage = dropInfo.resource?.extendedProps?.stage_code;
      if (roomStage != null && !isOwnRoomStage(roomStage)) return false;
      // Offline SP Scheduler: ĐGTC chỉ vào khu liên kết với phòng ĐGSC, không bắt đầu trước khi ĐGSC xong
      // (server kiểm tra lại: OfflineSecondaryService::validateMoves)
      const sp = draggedEvent.extendedProps?.offline_sp;
      if (hasSpScope && sp && !draggedEvent.extendedProps?.is_clearning) {
        if (sp.rooms?.length && dropInfo.resource && !sp.rooms.map(String).includes(String(dropInfo.resource.id))) return false;
        if (sp.ready && dropInfo.start < new Date(String(sp.ready).replace(' ', 'T'))) return false;
      }
    }

    if (userID == 1 || userID == 5) {
      return true;
    }

    if (draggedEvent.extendedProps.finished) { return false; }
    return true;
  };

  const toggleNoteModal = () => {
    setShowNoteModal(!showNoteModal)
  }

  const handleSubmit = async (e) => {

    if (!authorization) return;
    e.stopPropagation();

    // 🔹 Lấy tháng/năm hiện tại từ calendar
    const api = calendarRef.current?.getApi();
    const activeStart = api?.view?.activeStart;
    const calYear = activeStart ? new Date(activeStart).getFullYear() : new Date().getFullYear();
    const calMonth = activeStart ? new Date(activeStart).getMonth() + 1 : new Date().getMonth() + 1;

    Swal.fire({
      title: 'Đang kiểm tra dữ liệu...',
      allowOutsideClick: false,
      didOpen: () => Swal.showLoading()
    });

    let checkResult = null;
    let validateResult = { errors: [] };
    const checkFailures = [];

    // allSettled chứ không phải Promise.all: gộp chung thì 1 API lỗi là nuốt luôn
    // kết quả của API kia, và submit lọt qua mà không ai biết.
    const [resYield, resValidate] = await Promise.allSettled([
      // Weighing Scheduler chỉ submit lịch cân: không xét chính sách sản lượng của phân xưởng
      weighOnly ? Promise.resolve({ data: null }) : axios.post('/Schedual/yield_policy/check', { year: calYear, month: calMonth }),
      axios.post('/Schedual/validate_submit', { submit_type: 'production' })
    ]);

    if (resYield.status === 'fulfilled') {
      checkResult = resYield.value.data;
    } else {
      checkFailures.push('Chính sách sản lượng');
      console.warn('Lỗi kiểm tra chính sách sản lượng:', resYield.reason);
    }

    if (resValidate.status === 'fulfilled') {
      validateResult = resValidate.value.data || { errors: [] };
    } else {
      checkFailures.push('Kiểm tra vi phạm lịch');
      console.warn('Lỗi kiểm tra vi phạm lịch:', resValidate.reason);
    }

    Swal.close();

    // 🔹 1. BẮT ĐẦU CHẶN LỖI LỊCH NGHIÊM TRỌNG (Gộp Frontend & Backend)
    const errorEvents = [...(validateResult.errors || [])];
    const allEvents = (api?.getEvents() || []).filter(evt => !evt.extendedProps?.is_running
      && (!weighOnly || eventInWeighScope(evt))); // Weighing Scheduler: chỉ xét lịch cân + Sự Kiện Khác ở phòng cân

    allEvents.forEach(evt => {
      if (moment(evt.start).isBefore(moment())) return; // Bỏ qua các sự kiện trong quá khứ
      const bg = (evt.backgroundColor || '').toLowerCase();
      const violations = (evt.extendedProps?.violation_colors || []).map(c => (c || '').toLowerCase());
      // Màu lỗi có thể nằm ở sọc vi phạm phụ chứ không riêng màu nền chính, và một lô có thể
      // vi phạm nhiều thứ cùng lúc (vd Thiếu Khuôn + trễ hạn KCS) nên phải giữ đủ danh sách.
      // Lỗi đen do sự kiện đã Nhận phòng (sequence_locked) không dời được nữa nên không chặn, các lỗi khác vẫn xét.
      const seqLocked = !!evt.extendedProps?.sequence_locked;
      const errorColors = [...new Set([bg, ...violations].filter(c => ERROR_REASONS[c] && !(seqLocked && c === SEQUENCE_COLOR)))];
      const errorColor = errorColors[0];
      if (errorColor) {
        // Tránh trùng lặp nếu backend đã trả về
        const planId = evt.extendedProps?.plan_id;
        if (!errorEvents.some(e => (planId && e.plan_id === planId) || (e.title === evt.title && moment(e.start).isSame(evt.start)))) {

          const stageMap = { 1: 'Cân', 2: 'Cân', 3: 'Pha Chế', 4: 'Trộn Hoàn Tất', 5: 'Dập Viên / Nang', 6: 'Bao Phim', 7: 'ĐGSC', 10: 'ĐGTC', 11: 'In BB' };
          const stageName = stageMap[evt.extendedProps?.stage_code] || 'Công đoạn ' + (evt.extendedProps?.stage_code || '');
          const roomName = evt.getResources && evt.getResources().length > 0 ? evt.getResources()[0].title : (evt.extendedProps?.resourceId || 'N/A');
          const fullTitle = `${evt.title} (${stageName} - ${roomName})`;

          let reason = evt.extendedProps?.subtitle || '';
          if (seqLocked) reason = reason.split('\n').filter(l => !l.startsWith('⛔ Sai trình tự')).join('\n');
          if (!reason) {
            reason = errorColors.map(c => ERROR_REASONS[c]).join(' | ');
          } else {
            reason = reason.replace(/\n/g, '<br/>');
          }

          errorEvents.push({
            plan_id: planId,
            title: fullTitle,
            start: evt.start,
            backgroundColor: errorColor,
            colors: errorColors,
            reason: reason
          });
        }
      }
    });

    const hasEventErrors = errorEvents.length > 0;
    const hasYieldErrors = checkResult && checkResult.can_submit === false;

    // 🔹 3. Tổng hợp và hiển thị nếu có lỗi
    if (hasEventErrors || hasYieldErrors) {
      const isTwoCols = hasEventErrors && hasYieldErrors;
      let combinedHtml = `<div style="text-align:left; display: ${isTwoCols ? 'grid' : 'block'}; grid-template-columns: ${isTwoCols ? '1fr 1fr' : '1fr'}; gap: 20px;">`;

      if (hasEventErrors) {
        const rows = errorEvents.map(evt => {
          const bg = (evt.backgroundColor || '').toLowerCase();
          const dots = (evt.colors?.length ? evt.colors : [bg])
            .map(c => `<span title="${ERROR_REASONS[c] || ''}" style="display:inline-block; width:12px; height:12px; background-color:${String(c).substring(0, 7)}; border-radius:50%; margin-right:4px; vertical-align:middle;"></span>`)
            .join('');
          const reason = evt.reason || 'Lỗi không xác định';
          const dateStr = evt.start ? moment(evt.start).format('DD/MM/YYYY') : '';
          return `<tr>
            <td style="padding:8px;border-bottom:1px solid #f1f5f9;text-align:left;color:#334155;">${evt.title}</td>
            <td style="padding:8px;border-bottom:1px solid #f1f5f9;text-align:center;color:#64748b;">${dateStr}</td>
            <td style="padding:8px;border-bottom:1px solid #f1f5f9;color:${bg.substring(0, 7)};font-weight:600;text-align:left;">
              <span style="margin-right:2px;">${dots}</span>
              ${reason}
            </td>
          </tr>`;
        }).join('');

        combinedHtml += `
          <div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:16px; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
            <p style="color:#dc2626; margin-bottom:14px; font-size:1.1rem; border-bottom:1px solid #fee2e2; padding-bottom:10px;">
              <b><i class="fas fa-exclamation-triangle"></i> Lịch vi phạm quy tắc</b>
            </p>
            <div style="max-height:280px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:6px;">
              <table style="width:100%; border-collapse:collapse; font-size:13px;">
                 <thead style="position: sticky; top: 0; background: #f8fafc; z-index: 1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                   <tr>
                     <th style="padding:10px 8px;text-align:left;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">Tên Kế Hoạch</th>
                     <th style="padding:10px 8px;text-align:center;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">Ngày Bắt Đầu</th>
                     <th style="padding:10px 8px;text-align:left;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">Lỗi Vi Phạm</th>
                   </tr>
                 </thead>
                 <tbody>${rows}</tbody>
              </table>
            </div>
          </div>
        `;
      }

      if (hasYieldErrors) {
        const minPct = checkResult.min_submit_pct ?? 100;
        const violationRows = (checkResult.violations || [])
          .map(v => `<tr>
            <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;color:#334155;">${v.date}</td>
            <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;color:#64748b;">${Number(v.theory_dvl).toLocaleString()}</td>
            <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:right;color:#64748b;">${Number(v.target_dvl).toLocaleString()}</td>
            <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;text-align:center;color:#dc2626;font-weight:700;">${v.pct}%</td>
          </tr>`)
          .join('');

        const monthRow = checkResult.month_pct !== null && !checkResult.month_ok
          ? `<div style="margin-top:16px;padding:12px 14px;background:#fef2f2;border-radius:6px;border:1px solid #fecaca;font-size:.9rem;">
              <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <i class="fas fa-calendar-alt" style="color:#dc2626;font-size:1.1rem;"></i>
                <strong style="color:#991b1b;">Target cả tháng chưa đạt 100%</strong>
              </div>
              <div style="color:#b91c1c;">
                Hiện tại: <b>${Number(checkResult.total_theory).toLocaleString()}</b> / Target: <b>${Number(checkResult.target_month).toLocaleString()}</b> ĐV
                <strong style="color:#dc2626;float:right;font-size:1.05rem;">(${checkResult.month_pct}%)</strong>
              </div>
            </div>`
          : '';

        const dailySection = violationRows
          ? `<div>
              <p style="color:#475569;margin-bottom:10px;font-size:.9rem;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-calendar-day" style="color:#7c3aed;"></i>
                <span>Các ngày làm việc chưa đạt ngưỡng <strong style="color:#7c3aed;">${minPct}%</strong> target/ngày:</span>
              </p>
              <div style="max-height:240px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:6px;">
                <table style="width:100%;border-collapse:collapse;font-size:.84rem;">
                  <thead style="position: sticky; top: 0; background: #f8fafc; z-index: 1; box-shadow: 0 1px 2px rgba(0,0,0,0.05);"><tr>
                    <th style="padding:10px;text-align:left;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">Ngày</th>
                    <th style="padding:10px;text-align:right;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">SL LT (ĐV)</th>
                    <th style="padding:10px;text-align:right;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">Target (ĐV)</th>
                    <th style="padding:10px;text-align:center;border-bottom:1px solid #e2e8f0;color:#475569;font-weight:600;">% Đạt</th>
                  </tr></thead>
                  <tbody>${violationRows}</tbody>
                </table>
              </div>
            </div>`
          : '';

        combinedHtml += `
          <div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:16px; box-shadow:0 2px 4px rgba(0,0,0,0.02); display:flex; flex-direction:column;">
            <p style="color:#dc2626; margin-bottom:14px; font-size:1.1rem; border-bottom:1px solid #fee2e2; padding-bottom:10px;">
              <b><i class="fas fa-chart-line"></i> Vi phạm Chính sách sản lượng</b>
            </p>
            ${dailySection}
            ${monthRow}
          </div>
        `;
      }

      combinedHtml += '</div>';

      Swal.fire({
        title: `❌ Không thể Submit — Tháng ${calMonth}/${calYear}`,
        html: combinedHtml,
        icon: 'error',
        confirmButtonText: 'Đóng',
        confirmButtonColor: '#3085d6',
        width: '80%'
      });
      return;
    }

    // 🔹 4. Cảnh báo không chặn submit (thiếu lịch CĐ liền trước, lịch cách hôm nay quá xa): liệt kê để người dùng xem lại
    const submitWarnings = validateResult.warnings || [];
    const warningHtml = submitWarnings.length
      ? `<div style="text-align:left;background:#f0fdfa;border:1px solid #5eead4;border-radius:6px;padding:10px 12px;margin-top:8px;">
           <b style="color:#0f766e;">🧩 ${submitWarnings.length} lịch cần xem lại trước khi submit (không chặn):</b>
           <div style="max-height:260px;overflow-y:auto;margin-top:8px;">
             <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
               <thead style="position:sticky;top:0;background:#f8fafc;"><tr>
                 <th style="padding:6px;text-align:left;border-bottom:1px solid #e2e8f0;">Lô</th>
                 <th style="padding:6px;text-align:left;border-bottom:1px solid #e2e8f0;">Công đoạn - Phòng</th>
                 <th style="padding:6px;text-align:center;border-bottom:1px solid #e2e8f0;">Bắt đầu</th>
                 <th style="padding:6px;text-align:left;border-bottom:1px solid #e2e8f0;">Vấn đề & cách xử lý</th>
               </tr></thead>
               <tbody>${submitWarnings.map(w => `<tr>
                 <td style="padding:6px;border-bottom:1px solid #f1f5f9;">${w.title}</td>
                 <td style="padding:6px;border-bottom:1px solid #f1f5f9;">${w.stage} - ${w.room}</td>
                 <td style="padding:6px;border-bottom:1px solid #f1f5f9;text-align:center;">${moment(w.start).format('HH:mm DD/MM/YYYY')}</td>
                 <td style="padding:6px;border-bottom:1px solid #f1f5f9;color:#0f766e;">${String(w.reason || '').replace(/\n/g, '<br/>')}</td>
               </tr>`).join('')}</tbody>
             </table>
           </div>
         </div>`
      : '';

    Swal.fire({
      title: weighOnly ? (scopeKind === 'both' ? 'Bạn muốn submit lịch cân và ĐGTC Offline đã sắp?' : scopeKind === 'sp' ? 'Bạn muốn submit lịch ĐGTC Offline đã sắp?' : 'Bạn muốn submit lịch cân đã sắp?') : 'Bạn muốn submit toàn bộ lịch đã sắp?',
      html: (checkFailures.length
        ? `<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:6px;padding:10px 12px;color:#92400e;font-size:.9rem;text-align:left;">
             <b>⚠️ Không chạy được: ${checkFailures.join(', ')}.</b><br/>
             Lịch chưa được kiểm tra đầy đủ. Báo IT trước khi submit.
           </div>`
        : '') + warningHtml || undefined,
      width: submitWarnings.length ? '80%' : undefined,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Submit',
      cancelButtonText: 'Hủy',
      confirmButtonColor: 'rgba(5, 107, 9, 1)',
      cancelButtonColor: '#3085d6',

    }).then((result) => {
      if (result.isConfirmed) {
        axios.put('/Schedual/submit', { submit_type: 'production' })

          .then(res => {
            let data = res.data;
            if (typeof data === "string") {
              data = data.replace(/^<!--.*?-->/, "").trim();
              data = JSON.parse(data);
            }


            Swal.fire({
              icon: 'success',
              title: data.message,
              timer: 1500,
              showConfirmButton: false,
            });

            // Reload events after submit
            handleViewChange();

          })
          .catch(err => {
            Swal.fire({
              icon: 'error',
              title: 'Lỗi',
              timer: 500,
              showConfirmButton: false,
            });
            console.error("Finished error:", err.response?.data || err.message);
          });

      }
    })
  }

  const handleAcceptQuanrantine = (e) => {

    if (!authorization) { return };
    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;
    if (!selectedEvents || selectedEvents.length === 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Chọn Lịch Cần Chấp Nhận',
        showConfirmButton: false,
        timer: 1000
      });
      return; // Dừng hàm ở đây
    }
    e.stopPropagation();
    Swal.fire({
      title: 'Bạn có chắc muốn chấp nhận thời gian biệt trữ hiện tại?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Chấp Nhận',
      cancelButtonText: 'Hủy',
      confirmButtonColor: 'rgba(94, 221, 51, 1)',
      cancelButtonColor: '#3085d6',

    }).then((result) => {
      if (result.isConfirmed) {
        axios.put('/Schedual/accpectQuarantine', {
          ids: selectedEvents,
          startDate: toLocalISOString(activeStart),
          endDate: toLocalISOString(activeEnd)
        })
          .then((res) => {
            let data = res.data;
            if (typeof data === "string") {
              data = data.replace(/^<!--.*?-->/, "").trim();
              data = JSON.parse(data);
            }
            setEvents(data.events);

            Swal.fire({
              icon: 'success',
              title: 'Hoàn Thành',
              showConfirmButton: false,
              timer: 1500
            });
          })

          .catch((error) => {
            Swal.fire({
              icon: 'error',
              title: 'Chấp Nhận lịch thất bại',
              text: 'Vui lòng thử lại sau.',
            });
            console.error("API error:", error.response?.data || error.message);
          });
      }

    });
  }

  const statusColors = {
    "Chưa làm": { backgroundColor: "white", color: "black" },
    "Đã Cân": { backgroundColor: "#e3f2fd", color: "#0d47a1" },
    "Đã PC": { backgroundColor: "#bbdefb", color: "#0d47a1" },
    "Đã THT": { backgroundColor: "#90caf9", color: "#0d47a1" },
    "Đã ĐH": { backgroundColor: "#64b5f6", color: "white" },
    "Đã BP": { backgroundColor: "#1e88e5", color: "white" },
    "Hoàn Tất": { backgroundColor: "#0d47a1", color: "white" }

  };

  const getStatusStyleString = (status) => {
    const style = statusColors[status];
    if (!style) return '';

    return `
        background-color: ${style.backgroundColor};
        color: ${style.color};
      `;
  };

  const EventContent = (arg) => {
    const event = arg.event;
    const props = event._def.extendedProps;

    // Nền ngày phân xưởng đi làm (Ngày Làm Việc Ngoại Lệ): chỉ tô màu, không vẽ nội dung
    if (props.is_off_exception) return { html: '' };

    // Phòng đang bận (trang Thực Thi Sản Xuất): thanh chỉ xem, từ lúc Nhận phòng, dài theo thời lượng lịch đã sắp.
    // Tô nền phần đã diễn ra (tới bây giờ), phần chưa diễn ra để trống; chiều cao như các sự kiện khác.
    if (props.is_running) {
      const escHtml = t => String(t ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
      const s0 = event.start.getTime();
      const e0 = event.end ? event.end.getTime() : s0;
      const pct = e0 > s0 ? Math.max(0, Math.min(100, (Date.now() - s0) / (e0 - s0) * 100)) : 100;
      const fill = props.fill_color || '#fde68a';
      const tip = escHtml(props.is_released
        ? `${event.title} · Nhận phòng ${props.received_at} · Trả phòng ${props.released_at} · chờ xác nhận hoàn thành`
        : `${event.title} · Nhận phòng ${props.received_at}` + (props.planned_end ? ` · dự kiến xong ${props.planned_end}` : ''));
      const endText = props.is_released ? props.released_at : props.planned_end;
      return {
        html: `<div title="${tip}" style="position: relative; height: 100%; max-height: 60px; overflow: hidden; padding: 1px 4px;
          font-size: ${arg.eventFontSize || 12}px; line-height: 15px; color: ${event.textColor || '#78350f'};
          background: linear-gradient(to right, ${fill} 0 ${pct}%, transparent ${pct}% 100%);">
          <div style="font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${escHtml(event.title)}</div>
          <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${props.is_released ? 'Nhận ' : 'từ '}${props.received_at}${endText ? ` → ${props.is_released ? 'Trả ' : ''}${endText}` : ''}</div>
        </div>`
      };
    }

    if (props.is_personnel) {
      const startTime = moment(event.start).format('HH:mm');
      const endTime = moment(event.end).format('HH:mm');
      const html = `
        <div class="custom-personnel-event" style="
          padding: 2px 6px; 
          font-size: 11px; 
          font-weight: bold;
          line-height: 16px; 
          white-space: nowrap; 
          overflow: hidden; 
          text-overflow: ellipsis; 
          background-color: #dbeafe; 
          color: #1e40af; 
          border: 1px solid #bfdbfe; 
          border-radius: 4px;
          height: 20px;
          display: flex;
          align-items: center;
          width: 100%;
          box-sizing: border-box;
        ">
          <span>${event.title} (${startTime} - ${endTime})</span>
        </div>
      `;
      return { html };
    }

    const isTimelineMonth = arg.view.type === 'resourceTimelineMonth';
    const eventDate = dayjs(event.start).format('YYYY-MM-DD'); // Ngày thực hiện trên lịch

    // Viền xanh (đã chấp nhận) / đỏ (trễ hạn) chỉ dành cho khối BT-HC chính chưa xong:
    // bỏ với khối vệ sinh và lịch đã hoàn thành (Nhận + Trả phòng hoặc xác nhận theo KH)
    const maintBorder = props.stage_code == 8 && !props.is_clearning && props.finished != 1 && !props.room_received;
    const isTank = props.tank == 1 && maintBorder;
    const productionChangeEvent = props.keep_dry == 1 && props.stage_code == 8;

    let isLate = false;

    if (maintBorder) {
      // ƯU TIÊN: Bóc tách ngày tới hạn từ Title (Vì Tile chứa ngày gốc 'min_due' từ Backend)
      let rawDueDate = null;
      if (event.title && event.title.includes('Ngày tới hạn:')) {
        const match = event.title.match(/Ngày tới hạn:\s*([\d\/-]+)/);
        if (match) rawDueDate = match[1];
      }

      // Nếu title không có mới dùng đến props
      if (!rawDueDate) rawDueDate = props.expected_date;

      const cleanDueDate = rawDueDate ? String(rawDueDate).replace(/-$/, '').trim() : null;
      const dueDate = moment(cleanDueDate, ['YYYY-MM-DD', 'DD/MM/YYYY']);
      const planDate = moment(event.start);

      if (dueDate.isValid() && planDate.isValid()) {
        if (props.code?.includes('_HC')) {
          if (planDate.isAfter(dueDate, 'day')) isLate = true;
        } else {
          // Ngưỡng gia hạn: Monthly (7 ngày), các loại khác (21 ngày)
          const threshold = props.Inst_sch_type === "Monthly" ? 7 : 21;
          const limitDate = dueDate.clone().add(threshold, 'days');

          if (planDate.isAfter(limitDate, 'day')) isLate = true;
        }
      }
    }

    let tankStyle = '';

    if (isTank && isLate) {
      // Vừa xong vừa trễ: Tăng độ dày outline lên 6px để bao trùm nổi bật hơn
      tankStyle = 'border: 3px solid #22ff00ff; outline: 6px solid #ff0000; outline-offset: 2px; box-shadow: 0 0 15px #ff0000; border-radius: 4px; z-index: 10;';
    } else if (isTank) {
      tankStyle = 'border: 3px solid #22ff00ff; box-shadow: 0 0 8px #22ff00ff; border-radius: 4px;';
    } else if (isLate) {
      // Chỉ trễ: Tăng kích thước biên lên 6px
      tankStyle = 'border: 6px solid #ff0000ff; box-shadow: 0 0 15px #ff0000; border-radius: 4px;';
    }

    let violationBars = '';
    const violationCount = props.violation_colors?.length || 0;
    if (violationCount > 0) {
      violationBars = `
        <div style="position: absolute; top: 0; bottom: 0; right: 0; display: flex; flex-direction: row; opacity: 1; z-index: 1; overflow: hidden; border-top-right-radius: 3px; border-bottom-right-radius: 3px; box-shadow: -2px 0 5px rgba(0,0,0,0.5);">
          ${props.violation_colors.map(c => {
        const label = ERROR_REASONS[String(c).toLowerCase()] || WARNING_REASONS[String(c).toLowerCase()] || '';
        return `<div title="${label}" style="width: 4px; background-color: ${c}; height: 100%;"></div>`;
      }).join('')}
        </div>
      `;
    }

    let html = `
        <div class="relative group custom-event-content" data-event-id="${event.id}" style="${tankStyle}; padding-right: ${violationCount > 0 ? violationCount * 4 + 2 : 0}px; max-height: 60px; overflow: hidden;">
          ${violationBars}
          <div style="font-size:${arg.eventFontSize || 12}px; ${isTank ? 'padding: 0px;' : ''} position: relative; z-index: 2;">
            
          ${productionChangeEvent ? `
              <div 
                class="absolute top-[-15px] left-2 px-1 rounded shadow bg-[#fff3cd] text-[#856404] border border-[#ffeeba]"
                style="font-size: 10px;"
                title="Lịch bị thay đổi bởi Phân xưởng"
              >
                ⚠️ <b>${props.schedualed_by ?? ''}</b>
              </div>
            ` : ''}
  
          ${!props.is_clearning && props.finished == 0 ? `
              <span 
                style="
                  position:absolute;
                  top:2px;
                  right:2px;
                  display:inline-block;
                  width:8px;
                  height:8px;
                  border-radius:50%;
                  background:${props.submit ? 'green' : 'red'};
                  z-index:10;
                ">
              </span>
            ` : ''}
  
            <b style="color: ${props.textColor};">  ${event.title} ${!props.is_clearning && showRenderBadge ? props.subtitle : ''} </b>${!props.is_clearning && props.blister_mold_code && (props.stage_code == 7 || props.stage_code == 5) ? `
              <span class="px-1 py-0 rounded shadow-sm bg-[#3b82f6] text-white" style="font-size: 8.8px; line-height: 1.2; display: inline-block; vertical-align: middle; margin-left: 4px;">
                <b>${props.blister_mold_code}</b>
              </span>
            ` : ''}
            ${!isTimelineMonth ? `
              <br/>
              ${arg.view.type !== 'resourceTimelineQuarter' && !props.is_clearning ?
          `<div style="color: ${props.textColor} ;" >${moment(event.start).format('HH:mm DD/MM/YY')} ➝ ${moment(event.end).format('HH:mm DD/MM/YY')}</div>`
          : ''}
            ` : ''}

        </div>
      `;

    if (!props.is_clearning && showRenderBadge && props.campaign_code) {
      html += `
                <div 
                  class="absolute bottom-[2px] right-[2px] px-1 rounded shadow-sm bg-white/90 text-red-600 z-[20]"
                  style="font-size: 10px; line-height: 1;"
                  title="Mã Chiến dịch"
                ><b>${props.campaign_code}</b></div>`;
    }



    if (!props.is_clearning && props.mold_warning) {
      html += `
                <div
                  class="absolute top-[-10px] left-[2px] px-1 rounded shadow-sm bg-red-600 text-white z-[20]"
                  style="font-size: 10px; line-height: 1;"
                ><b>${props.mold_warning}</b></div>`;
    }

    // Cảnh báo xếp sai thiết bị theo ma trận "Cảnh Báo Nguồn NL".
    // Khung sự kiện có overflow:hidden nên badge phải nằm trong khung mới thấy được.
    if (!props.is_clearning && props.source_warning) {
      html += `
                <div
                  class="absolute bottom-[2px] left-[2px] px-1 rounded shadow-sm bg-orange-600 text-white z-[20]"
                  style="font-size: 10px; line-height: 1; max-width: 60%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                  title="${props.source_warning}"
                ><b>${props.source_warning}</b></div>`;
    }

    // Nhắc nhở khai kèm thiết bị trong ma trận, vd: "Khử ẩm" - badge trên bên phải sự kiện
    if (!props.is_clearning && props.source_reminder) {
      html += `
                <div
                  class="absolute px-1 rounded shadow-sm bg-amber-400 text-black border border-amber-600 z-[20]"
                  style="top: ${showRenderBadge ? 18 : 2}px; right: 2px; font-size: 10px; line-height: 1.2; max-width: 70%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"
                  title="Nhắc nhở: ${props.source_reminder}"
                ><b>🔔 ${props.source_reminder}</b></div>`;
    }


    if (!props.is_clearning && showRenderBadge) {
      const style = getStatusStyleString(props.status);

      html += `
              <div 
                class="absolute top-[2px] right-[2px] px-1 rounded shadow-sm z-[20]"
                style="${style}; font-size: 10px; line-height: 1.2;"
                title="Trạng Thái SX"
              >
                <b>${props.status ?? ''}</b>
              </div>
            `;
    }

    if (authorization && props.finished == 0 && props.tank == 0 && props.stage_code != 8 && (!weighOnly || eventInWeighScope(event))) {
      html += `
          <button 
            class="edit-single-event-btn"
            data-event-id="${event.id}"
            title="Sửa nhanh"
          >
            ✏️
          </button>
        `;
    }

    html += `</div>`;
    return { html };
  };



  const buildOffDayEvents = (offDays) => {
    return offDays.map(dateStr => ({
      id: `off-${dateStr}`,
      start: `${dateStr}T06:00:00`,
      end: dayjs(dateStr).add(1, 'day').format('YYYY-MM-DD') + 'T06:00:00',
      display: 'background',
      className: 'fc-ngay-nghi'
    }));
  };

  // Ngày nghỉ công ty mà phân xưởng đi làm (off_days_exception): nền xanh lá thay nền ngày nghỉ
  const buildOffDayExceptionEvents = (list) => {
    return list.map(ex => ({
      id: `offex-${ex.date}`,
      start: `${ex.date}T06:00:00`,
      end: dayjs(ex.date).add(1, 'day').format('YYYY-MM-DD') + 'T06:00:00',
      display: 'background',
      className: 'fc-ngay-lam-bu',
      extendedProps: { is_off_exception: true },
    }));
  };
  const offDayExceptionMap = useMemo(
    () => new Map(offDayExceptions.map(ex => [ex.date, ex])),
    [offDayExceptions]
  );

  const lotLinks = useLotLinks(calendarRef, activePlanMasterIds, events, onlineRoomSet); // LotLinks (thử nghiệm)
  const roomWip = useRoomWip(calendarRef, events); // RoomWip (thử nghiệm)

  // WeighAssist: nút "⚖ Lô cần cân" (lọc) + "Gợi ý lịch cân"
  const selectWeighEvents = useCallback((list) => {
    clearAllEventSelection();
    setSelectedEvents(list);
    selectedEventsRef.current = list;
    list.forEach(sel => markEventSelected(document.querySelector(`.fc-event[data-event-id="${sel.id}"]`)));
  }, []);
  const weighAssist = useWeighAssist({
    calendarRef, events, resources, authorization, selectedEvents,
    onSelect: selectWeighEvents, pendingChanges, setPendingChanges,
    onGoto: (date) => handleViewChange(null, 'goto', date),
  });
  // OfflineSp: nút "📦 ĐGTC Offline" (ghép cặp phòng ĐGSC Offline ↔ khu ĐGTC, danh sách, Gợi ý ĐGTC)
  const offlineSp = useOfflineSp({
    calendarRef, events, resources, authorization, selectedEvents,
    onSelect: selectWeighEvents, pendingChanges, setPendingChanges,
    onGoto: (date) => handleViewChange(null, 'goto', date),
    onlineRoomSet, roomLinks,
    autoOn: scopeKind === 'sp', // chỉ Offline SP Scheduler (không kèm role cân): mở sẵn chế độ ghép cặp
  });

  const calendarEvents = useMemo(() => {
    const base = [
      ...events,                     // event sản xuất
      ...weighAssist.draftEvents,    // WeighAssist: khối cân nháp chưa lưu
      ...offlineSp.draftEvents,      // OfflineSp: khối ĐGTC nháp chưa lưu
      ...buildOffDayEvents(offDays), // background ngày nghỉ
      ...buildOffDayExceptionEvents(offDayExceptions), // background ngày phân xưởng đi làm (ngoại lệ)
      ...runningEvents,              // phòng đang bận (Nhận phòng → hiện tại)
    ];
    if (showPersonnel) {
      return [...base, ...personnelEvents];
    }
    return base;
  }, [events, weighAssist.draftEvents, offlineSp.draftEvents, offDays, offDayExceptions, personnelEvents, runningEvents, showPersonnel]);

  const displayResources = useMemo(() => {
    let baseRes = resources || [];
    if (!showPersonnel) {
      baseRes = baseRes.filter(r => !r.is_personnel_sub);
    }
    const beforeUserFilter = baseRes; // WeighAssist: phòng cân luôn hiện khi bật "Lô cần cân"
    if (selectedStagesFilter && selectedStagesFilter.length > 0) {
      baseRes = baseRes.filter(r => selectedStagesFilter.includes(r.stage_name));
    }
    if (selectedRoomsFilter && selectedRoomsFilter.length > 0) {
      baseRes = baseRes.filter(r => selectedRoomsFilter.includes(r.title));
    }
    baseRes = lotLinks.filterResources(baseRes); // LotLinks (thử nghiệm): Ctrl + double-click ẩn phòng không liên quan
    baseRes = weighAssist.filterResources(baseRes, beforeUserFilter); // WeighAssist: chỉ phòng cân + phòng có lô cần cân
    baseRes = offlineSp.filterResources(baseRes, beforeUserFilter); // OfflineSp: phòng ĐGSC Offline xếp cặp với khu ĐGTC
    return roomWip.resources(baseRes); // RoomWip (thử nghiệm): thêm dòng con Tồn chờ vào
  }, [resources, showPersonnel, selectedStagesFilter, selectedRoomsFilter, roomWip.resources, lotLinks.filterResources, weighAssist.filterResources, offlineSp.filterResources]);

  const handleConfirmClearningValidation = (e) => {
    const ids = selectedEvents.map(row =>
      Number(row.id.split('-')[0])
    );

    const { activeStart, activeEnd } = calendarRef.current?.getApi().view;
    axios.put('/Schedual/clearningValidation', {
      ids: ids,
      startDate: toLocalISOString(activeStart),
      endDate: toLocalISOString(activeEnd)
    })
      .then(res => {
        let data = res.data;
        if (typeof data === "string") {
          data = data.replace(/^<!--.*?-->/, "").trim();
          data = JSON.parse(data);
        }
        setEvents(data.events);
        setSelectedEvents([]);
        selectedEventsRef.current = [];
        clearAllEventSelection();
      }
      ).catch(err => {
        Swal.fire({
          icon: 'error',
          title: 'Lỗi',
          timer: 1500
        });
        console.error("API error:", err.response?.data || err.message);
      }
      );

    return;
  }

  const handleCleaninglevelchange = (e) => {


    const hasInvalidEvent = selectedEvents.some(row => {
      const type = row.id.split('-')[1];
      // Chỉ cho phép 'cleaning' hoặc 'cleaning-theory'. Nếu là 'main' hoặc không phải cleaning thì là invalid.
      const isCleaning = type && type.includes('cleaning');
      const isFinished = row.finished == 1; // Giả sử model có field finished. Nếu không, kiểm tra id. split('-')[2] == 'theory' có thể coi là OK? 
      // User nói "event chính hoặc event đã hoàn thành"
      return !isCleaning || isFinished;
    });

    if (hasInvalidEvent) {
      Swal.fire({
        icon: 'error',
        title: 'Lỗi chọn lịch',
        text: 'Chỉ được chọn các lịch Vệ sinh chưa hoàn thành. Vui lòng kiểm tra lại.',
        timer: 3000
      });
      return;
    }

    const ids = selectedEvents.map(row => Number(row.id.split('-')[0]));




    if (ids.length === 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Thông báo',
        text: 'Vui lòng chọn ít nhất một lịch sản xuất để thay đổi cấp vệ sinh.',
        timer: 2000
      });
      return;
    }

    Swal.fire({
      title: 'Chọn cấp vệ sinh',
      input: 'select',
      inputOptions: {
        'VS-I': 'Vệ sinh cấp I (VS-I)',
        'VS-II': 'Vệ sinh cấp II (VS-II)'
      },
      inputPlaceholder: '--- Chọn cấp vệ sinh ---',
      showCancelButton: true,
      confirmButtonText: 'Xác nhận',
      cancelButtonText: 'Hủy',
      inputValidator: (value) => {
        if (!value) {
          return 'Bạn cần chọn một cấp vệ sinh!';
        }
      }
    }).then((result) => {
      if (result.isConfirmed) {
        const clearning_type = result.value;
        const { activeStart, activeEnd } = calendarRef.current?.getApi().view;

        axios.put('/Schedual/cleaninglevelchange', {
          ids: ids,
          startDate: toLocalISOString(activeStart),
          endDate: toLocalISOString(activeEnd),
          clearning_type: clearning_type,
        })
          .then(res => {
            let data = res.data;
            if (typeof data === "string") {
              data = data.replace(/^<!--.*?-->/, "").trim();
              data = JSON.parse(data);
            }
            setEvents(data.events);
            setSelectedEvents([]);
            selectedEventsRef.current = [];
            clearAllEventSelection();
            Swal.fire({
              icon: 'success',
              title: 'Thành công',
              text: 'Đã cập nhật cấp vệ sinh và định mức thành công.',
              timer: 1500
            });
          })
          .catch(err => {
            Swal.fire({
              icon: 'error',
              title: 'Lỗi',
              text: 'Có lỗi xảy ra khi cập nhật cấp vệ sinh.',
              timer: 2000
            });
            console.error("API error:", err.response?.data || err.message);
          });
      }
    });
  }

  // Lọc Resource dựa trên danh sách sản phẩm được chọn
  const resourceFiltered = useMemo(() => {
    if (selectedRows.length === 0) return resources;

    const validRoomCodes = new Set();
    const validRoomIds = new Set();

    selectedRows.forEach(row => {
      const perms = row.permisson_room;
      if (!perms) return;

      if (Array.isArray(perms)) {
        perms.forEach(code => validRoomCodes.add(code));
      } else if (typeof perms === "object") {
        // Trường hợp backend trả object {id: code}
        Object.values(perms).forEach(code => validRoomCodes.add(code));
        Object.keys(perms).forEach(id => validRoomIds.add(String(id)));
      } else {
        // Trường hợp id đơn lẻ
        validRoomIds.add(String(perms));
      }
    });

    return (resources || []).filter(res => {
      return validRoomCodes.has(res.code) || validRoomIds.has(String(res.id));
    });
  }, [resources, selectedRows]);

  const unsubmittedCount = useMemo(() => {
    if (!events) return 0;
    return events.filter(e => e.submit === 0 && e.finished === 0 && !e.is_clearning && e.stage_code !== 8).length;
  }, [events]);

  // Chiều cao lịch được ĐO theo vị trí thực tế của khung lịch trong viewport,
  // thay vì trừ một con số px cố định. Cách trừ cứng bị lệch khi máy dùng
  // display scaling 125/150%, zoom trình duyệt khác 100%, hoặc khi hàng filter
  // xuống dòng -> đáy lịch (nơi đặt thanh cuộn ngang) bị đẩy khỏi màn hình.
  //
  // QUAN TRỌNG (hiệu năng): kết quả đo được ghi thẳng vào CSS variable --cal-h
  // trên DOM node, KHÔNG đi qua React state. Component này rất lớn, mỗi lần
  // setState là render lại toàn bộ + FullCalendar dựng lại layout của hàng trăm
  // event. Ghi CSS variable chỉ tốn một lần reflow của trình duyệt.
  // FullCalendar nhận height="100%" cố định nên prop không bao giờ đổi.
  const calendarBoxRef = useRef(null);
  const topBarRef = useRef(null);

  useLayoutEffect(() => {
    const BOTTOM_GAP = 10; // chừa mép dưới cho thanh cuộn ngang
    let frame = null;
    let lastH = -1;

    const measure = () => {
      frame = null;
      const el = calendarBoxRef.current;
      if (!el) return;
      // Offset so với đỉnh document => không đổi khi trang bị cuộn
      const offsetTop = el.getBoundingClientRect().top + window.scrollY;
      const h = Math.max(320, Math.round(window.innerHeight - offsetTop - BOTTOM_GAP));
      if (h === lastH) return; // bỏ qua nếu không đổi -> không gây reflow thừa
      lastH = h;
      el.style.setProperty('--cal-h', `${h}px`);
    };

    const schedule = () => {
      if (frame) return; // gộp nhiều sự kiện dồn dập vào 1 lần đo
      frame = requestAnimationFrame(measure);
    };

    measure(); // đo đồng bộ trước lần paint đầu -> không bị nhảy chiều cao
    window.addEventListener('resize', schedule);
    // visualViewport bắn sự kiện khi đổi zoom trình duyệt / scaling hệ thống
    window.visualViewport?.addEventListener('resize', schedule);

    // Hàng filter + badge cảnh báo phía trên có thể cao thấp khác nhau
    // (chip xuống dòng, badge xuất hiện/biến mất) => đo lại khi nó đổi chiều cao
    const ro = new ResizeObserver(schedule);
    if (topBarRef.current) ro.observe(topBarRef.current);

    return () => {
      if (frame) cancelAnimationFrame(frame);
      window.removeEventListener('resize', schedule);
      window.visualViewport?.removeEventListener('resize', schedule);
      ro.disconnect();
    };
  }, []);

  // Toàn màn hình: chỉ gắn/gỡ 1 class trên <body>, phần ẩn nav do CSS lo.
  // Sau khi layout đổi thì phát lại sự kiện resize - vừa để đo lại --cal-h,
  // vừa để FullCalendar tính lại bề rộng cột (cả hai đều đã lắng nghe sẵn).
  useEffect(() => {
    document.body.classList.toggle('gantt-fullscreen', isFullscreen);
    const id = requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    return () => cancelAnimationFrame(id);
  }, [isFullscreen]);

  // Rời trang mà quên tắt thì nav vẫn phải hiện lại
  useEffect(() => () => document.body.classList.remove('gantt-fullscreen'), []);

  // Mở/đóng sidebar chỉ đổi bề rộng vùng chứa chứ không bắn sự kiện resize của
  // window. Trước đây lịch tự tính lại nhờ bị render lại theo cha; nay lịch
  // không còn render lại theo cha nên phải chủ động báo cho nó đo lại.
  useEffect(() => {
    const id = requestAnimationFrame(() => calendarRef.current?.getApi()?.updateSize());
    return () => cancelAnimationFrame(id);
  }, [showSidebar, percentShow]);

  // Cập nhật mỗi lần render: FullCalendar có thể không render lại (xem MemoFullCalendar)
  // nhưng các callback của nó luôn gọi được bản handler mới nhất qua ref này.
  fcLatest.current = {
    // OfflineSp: bấm thanh ĐGSC Offline đang thực thi / chờ XN (người không sắp được ĐGTC Offline thì bỏ qua)
    pickRunning: (event) => { if (!weighOnly || hasSpScope) offlineSp.toggleRunning(event); },
    handleEventClick,
    handleEventChange,
    takeSnapshot,
    handleGroupEventDrop,
    toggleEventSelect,
    handleEventReceive,
    handleEventMouseEnter,
    handleEventMouseLeave,
    handleClear,
    finisedEvent,
    handleEditEventClick,
    handleUndoFrontend,
    handleViewChange,
    handleCustomRange,
    handleSilentRefresh,
    handleShowList,
    toggleNoteModal,
    toggleCleaningEvents,
    toggleHistoryHover,
    toggleCascadeMode,
    toggleTheoryEvents,
    handleAutoSchedualer,
    handleDeleteAllScheduale,
    handleSaveChanges,
    handleDeleteScheduale,
    toggleSlotDuration,
    handleSubmit,
    handleAcceptQuanrantine,
    handleConfirmClearningValidation,
    handleCleaninglevelchange,
  };

  // Các state thực sự làm thay đổi hình ảnh của lịch. Chỉ khi một trong số này
  // đổi thì FullCalendar mới render lại (chọn/bỏ chọn sự kiện không nằm ở đây).
  const calendarDeps = [
    calendarEvents,
    displayResources,
    pendingChanges,
    activePlanMasterIds,
    selectedRows,
    sumBatchByStage,
    stageMap,
    heightResource,
    authorization,
    weighOnly, // Weighing Scheduler / Offline SP Scheduler: nút công cụ + nút sửa nhanh
    scopeKind,
    showRenderBadge,
    showPersonnel,
    isCleaningHidden,
    showHistoryHover,
    isCascadeMode,
    isFullscreen,
    showDetailHover,
    undoStack.length,
    overlapIds,
    roomWip.highlight, // RoomWip (thử nghiệm)
    weighAssist.on, weighAssist.targets, // WeighAssist
    offlineSp.on, offlineSp.lots, offlineSp.draftCount, offlineSp.runPicks, // OfflineSp
  ];

  return (

    <div className={`schedule-page transition-all duration-300 ${showSidebar ? percentShow == "30%" ? 'w-[70%]' : 'w-[85%]' : 'w-full'} float-left pt-4 pl-2 pr-2 ${isCleaningHidden ? 'hide-cleaning-events' : ''}`}>
      <style>{`
        .hide-cleaning-events .cleaning-event {
          display: none !important;
        }
        .fc-event-pending {
          box-shadow: 0 0 12px 3px rgba(250, 204, 21, 0.9) !important; /* Yellow shadow */
          border: 2px solid #eab308 !important; /* Darker yellow border */
          z-index: 10 !important; /* Ensure it stays on top of others */
        }
      `}</style>

      {/* Visual Indicator for Selected Events and Pending Changes */}
      {/* Hàng lọc + nhãn cảnh báo: CSS .schedule-topbar (calendar.css) làm gọn để lọc và nhãn nằm chung 1 hàng (14/12/2026) */}
      <div ref={topBarRef} className="schedule-topbar flex gap-3 mb-1 align-items-center justify-content-between" style={{ minHeight: '20px', flexWrap: 'wrap', rowGap: '4px' }}>
        <div style={{ zIndex: 10, marginLeft: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
          <MultiSelect
            value={selectedStagesFilter || stageFilterOptions.map(o => o.value)}
            options={stageFilterOptions}
            onChange={(e) => setSelectedStagesFilter(e.value)}
            optionLabel="label"
            placeholder="Lọc công đoạn"
            display="chip"
            maxSelectedLabels={1}
            selectedItemsLabel="{0} công đoạn"
            className="w-full md:w-9rem"
            filter
          />
          <MultiSelect
            value={selectedRoomsFilter || roomFilterOptions.map(o => o.value)}
            options={roomFilterOptions}
            onChange={(e) => setSelectedRoomsFilter(e.value)}
            optionLabel="label"
            placeholder="Lọc phòng sản xuất"
            display="chip"
            maxSelectedLabels={1}
            selectedItemsLabel="{0} phòng"
            className="w-full md:w-9rem"
            filter
          />
          {/* Khóa / Mở khóa TTSX (Ctrl + L) */}
          {authorization && <ExecLockButton />}
        </div>
        <div className="flex align-items-center justify-content-end" style={{ flexWrap: 'wrap', columnGap: '6px', rowGap: '4px', marginLeft: 'auto' }}>
          {showWarnBadges && blackViolationCount > 0 && (
            <div
              className="flex align-items-center gap-2 bg-purple-100 text-purple-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-purple-200 cursor-pointer"
              onClick={scrollToFirstBlackViolation}
              title="Nhấn để di chuyển đến sự kiện có lỗi chuỗi"
              style={{ cursor: 'pointer', userSelect: 'none' }}
            >
              <i className="pi pi-bolt"></i>
              <span className="font-bold text-sm">{blackViolationCount} Sự Kiện Đen</span>
            </div>
          )}
          {/* Nút "Sửa lỗi Cân" tạm ẩn (25/11/2026): dùng cụm Sắp lịch cân bán tự động. Bật lại: bỏ "false &&" */}
          {false && blackViolationCount > 0 && (
            <div
              className="flex align-items-center gap-2 bg-blue-100 text-blue-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-blue-200 cursor-pointer hover:bg-blue-200 transition-colors"
              onClick={() => handleFixAllWeighingViolations(null)}
              title="Click để tự động sửa tất cả lỗi đen của công đoạn Cân"
              style={{ cursor: 'pointer', userSelect: 'none' }}
            >
              <i className="pi pi-wrench"></i>
              <span className="font-bold text-sm">Sửa lỗi Cân</span>
            </div>
          )}
          {selectedEvents && selectedEvents.length > 0 && (
            <div
              className="flex align-items-center gap-2 bg-blue-100 text-blue-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-blue-200 cursor-pointer"
              onClick={scrollToSelectedEvent}
              title="Nhấn để di chuyển đến sự kiện đang chọn"
              style={{ cursor: 'pointer', userSelect: 'none' }}
            >
              <i className="pi pi-map-marker"></i>
              <span className="font-bold text-sm">{selectedEvents.length} Lô đang chọn</span>
            </div>
          )}
          {showWarnBadges && unsubmittedCount > 0 && (
            <div className="flex align-items-center gap-2 bg-red-100 text-red-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-red-200">
              <i className="pi pi-exclamation-circle"></i>
              <span className="font-bold text-sm">{unsubmittedCount} Lịch chưa submit</span>
            </div>
          )}
          {pendingChanges && pendingChanges.length > 0 && (
            <div className="flex align-items-center gap-2 bg-orange-100 text-orange-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-orange-200">
              <i className="pi pi-exclamation-triangle"></i>
              <span className="font-bold text-sm">{pendingChanges.length} Thay đổi chưa lưu</span>
              <i
                className="pi pi-times cursor-pointer hover:text-red-600 transition-colors ml-1"
                title="Hủy tất cả thay đổi"
                onClick={handleDiscardChanges}
              ></i>
            </div>
          )}
          {showWarnBadges && <RoomWipToggle roomWip={roomWip} />}{/* RoomWip (thử nghiệm) */}
          {showWarnBadges && moldWarningEvents.length > 0 && (
            <div
              className="flex align-items-center gap-2 bg-yellow-100 text-yellow-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-yellow-300 cursor-pointer hover:bg-yellow-200 transition-colors"
              onClick={handleNextMoldWarning}
              title="Click để lọc các phòng/thiết bị bị trùng khuôn"
            >
              <i className="pi pi-exclamation-triangle"></i>
              <span className="font-bold text-sm">{moldWarningEvents.length} Lịch trùng khuôn</span>
            </div>
          )}
          {showWarnBadges && overlapInfo.spots.length > 0 && (
            <div
              className="flex align-items-center gap-2 bg-red-100 text-red-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-red-300 cursor-pointer hover:bg-red-200 transition-colors"
              onClick={handleNextOverlap}
              title="Click để lọc các phòng có lịch trùng giờ và nhảy lần lượt tới từng chỗ trùng"
            >
              <i className="pi pi-clock"></i>
              <span className="font-bold text-sm">{overlapInfo.spots.length} Chỗ trùng giờ</span>
              <i
                className={`pi ${showOverlapMarks ? 'pi-eye' : 'pi-eye-slash'} ml-1 hover:text-red-600`}
                title={showOverlapMarks ? 'Ẩn đánh dấu trùng giờ trên lịch' : 'Hiện đánh dấu trùng giờ trên lịch'}
                onClick={(e) => { e.stopPropagation(); setShowOverlapMarks(v => !v); }}
              ></i>
            </div>
          )}
          {sourceWarningEvents.length > 0 && (
            <div
              className="flex align-items-center gap-2 bg-orange-100 text-orange-800 px-3 py-1 border-round-2xl shadow-1 border-1 border-orange-300 cursor-pointer hover:bg-orange-200 transition-colors"
              onClick={() => Swal.fire({
                icon: 'warning',
                title: 'Cảnh Báo Nguồn NL - Sai Thiết Bị',
                html: '<div style="text-align:left;max-height:50vh;overflow:auto">' +
                  sourceWarningEvents.map(e =>
                    `<div style="margin-bottom:8px"><b>${e.title || ''}</b><br>` +
                    `<span style="color:#c2410c">${e.source_warning}</span></div>`
                  ).join('') + '</div>',
                width: 700,
                confirmButtonText: 'Đã hiểu'
              })}
              title="Click để xem danh sách lịch xếp sai thiết bị theo cảnh báo nguồn NL"
            >
              <i className="pi pi-exclamation-triangle"></i>
              <span className="font-bold text-sm">{sourceWarningEvents.length} Lịch sai thiết bị nguồn NL</span>
            </div>
          )}
          {/* WeighAssist: cụm Sắp lịch cân bán tự động - để cuối hàng (sát mép phải) để không bị xô khi các nhãn cảnh báo hiện / ẩn */}
          {(!weighOnly || hasWeighScope) && <WeighAssistBar wa={weighAssist} />}
          {/* OfflineSp: chỉ hiện ở phân xưởng có phòng ĐGSC Offline (người sắp lịch cân không cần) */}
          {(!weighOnly || hasSpScope) && <OfflineSpBar sp={offlineSp} />}
        </div>
      </div>

      <div ref={calendarBoxRef} className="schedule-calendar-box">
        <MemoFullCalendar
          __deps={calendarDeps}
          schedulerLicenseKey="GPL-My-Project-Is-Open-Source"
          ref={calendarRef}
          height="100%"
          plugins={calendarPlugins}
          initialView="resourceTimelineMonth1d"
          firstDay={1}
          events={calendarEvents}
          eventResourceEditable={true}
          eventClassNames={(arg) => {
            const classes = [];
            const isCleaning = arg.event.extendedProps.is_clearning;
            const pmId = arg.event.extendedProps.plan_master_id;

            // Hiding/Showing cleaning events locally
            if (isCleaning) {
              classes.push('cleaning-event');
            }

            // Lead đã xác nhận sẽ chạy đúng lịch này -> tick xanh vắt qua góc trên bên phải
            // (gắn vào chính khung sự kiện để tâm tick trùng đúng góc, xem calendar.css)
            if (!isCleaning && Number(arg.event.extendedProps.comfirm_of_lead) === 1) {
              classes.push('fc-event-lead-confirmed');
            }

            // Hiệu ứng bóng mờ màu vàng cho các thay đổi chưa lưu
            if (pendingChanges && pendingChanges.some(p => String(p.id) === String(arg.event.id))) {
              classes.push('fc-event-pending');
            }

            // Trùng giờ với lô khác cùng phòng + cùng công đoạn (xem overlapInfo)
            if (overlapIds && overlapIds.has(String(arg.event.id))) {
              classes.push('fc-event-overlap');
            }

            classes.push(...roomWip.classesFor(arg.event)); // RoomWip (thử nghiệm): sáng lô nguồn / tiêu thụ
            classes.push(...weighAssist.classesFor(arg.event)); // WeighAssist: ẩn lô không cần chuẩn bị cân, huy hiệu ⚖
            classes.push(...offlineSp.classesFor(arg.event)); // OfflineSp: khối ĐGTC nháp, huy hiệu 📦 lô ĐGSC chưa xếp ĐGTC
            const weighKind = weighKindClass(arg.event); // nhãn loại cân phía trên thanh lịch: NL PC / Nang rỗng / NL BP
            if (weighKind) classes.push('fc-weigh-kind', weighKind);

            // Active Plan Master IDs focusing (logic from line 2956)
            if (activePlanMasterIds.length > 0) {
              if (activePlanMasterIds.includes(pmId) || lotLinks.focusPmIds?.has(String(pmId))) { // LotLinks (thử nghiệm): hiện cả lô đóng gói một phần cùng chuỗi
                classes.push('fc-event-focus');
              } else {
                classes.push('fc-event-hidden');
              }
            }

            return classes;
          }}
          resources={displayResources}
          resourceAreaHeaderContent="Phòng Sản Xuất"

          locale="vi"
          resourceAreaWidth="250px"
          expandRows={false}

          eventsSet={(events) => {
            const count = events.filter(e => (e.backgroundColor && e.backgroundColor.toLowerCase() === '#4d4b4bff') || (e.extendedProps?.violation_colors?.includes('#4d4b4bff'))).length;
            setBlackViolationCount(prev => (prev === count ? prev : count));
          }}

          editable={true}
          droppable={true}
          selectable={true}
          eventResizableFromStart={true}
          eventDurationEditable={true}


          eventClick={authorization ? ((info) => {
            // Thanh đang thực thi / chờ XN chỉ xem; riêng ĐGSC phòng Offline bấm được để chọn cho Gợi ý ĐGTC (29/12/2026)
            if (info.event.extendedProps.is_running) { fcLatest.current.pickRunning(info.event); return; }
            fcLatest.current.handleEventClick(info);
          }) : false}
          eventResize={authorization ? ((info) => fcLatest.current.handleEventChange(info)) : false}
          eventResizeStart={() => fcLatest.current.takeSnapshot()}
          eventDragStart={() => fcLatest.current.takeSnapshot()}
          eventDrop={authorization ? ((info) => fcLatest.current.handleGroupEventDrop(
            info,
            selectedEventsRef.current,
            fcLatest.current.toggleEventSelect,
            fcLatest.current.handleEventChange
          )) : false}
          eventReceive={authorization ? ((info) => fcLatest.current.handleEventReceive(info)) : false}
          eventMouseEnter={(info) => { if (!info.event.extendedProps.is_running) fcLatest.current.handleEventMouseEnter(info); }}
          eventMouseLeave={(info) => fcLatest.current.handleEventMouseLeave(info)}
          dateClick={authorization ? ((info) => fcLatest.current.handleClear(info)) : false}
          eventAllow={(dropInfo, draggedEvent) => fcLatest.current.finisedEvent(dropInfo, draggedEvent)}

          resourceGroupField="stage_name"
          resourceOrder='order_by'


          resourceGroupLabelContent={(arg) => {

            const stage_code = stageMap[arg.groupValue] || {};
            const highlight = selectedRows.some(row => row.stage_code == stage_code);

            // Chỉ còn tên công đoạn: sản lượng đã bỏ, tồn BTP xem bằng nút [Tồn BTP]
            return (
              <div style={{ fontWeight: "bold", color: highlight ? "red" : "black" }}>
                {arg.groupValue}
              </div>
            );

          }}

          // Phòng
          resourceLaneContent={roomWip.laneContent} // RoomWip (thử nghiệm)

          resourceLabelContent={(arg) => {
            if (isRoomWipRow(arg.resource)) return roomWip.labelContent(arg); // RoomWip (thử nghiệm)
            const res = arg.resource.extendedProps;

            if (res.is_personnel_sub) {
              return {
                html: `
                <div style="font-size: 11px; font-weight: bold; padding-left: 15px; color: #475569; line-height: 20px; display: flex; align-items: center; height: 20px;">
                  ${arg.resource.title}
                </div>
              `
              };
            }

            const busy = parseFloat(res.busy_hours) || 0;
            const yields = parseFloat(res.yield) || 0;
            const unit = res.unit || "";
            const total = parseFloat(res.total_hours) || 1;
            const efficiency = ((busy / total) * 100).toFixed(1);

            const highlight = selectedRows.some(row => {
              if (!row.permisson_room) return false;

              if (Array.isArray(row.permisson_room)) {
                return row.permisson_room.includes(res.code);
              } else if (typeof row.permisson_room === "object") {
                return Object.values(row.permisson_room).includes(res.code);
              } else {
                return row.permisson_room == arg.resource.id;
              }
            });

            const bgColor = highlight ? "#c6f7d0" : "transparent";
            const busyWidth = ((busy / total) * 100).toFixed(1);
            const heightResourcePx = heightResource || 40; // fallback nếu thiếu
            const html = `
            <div 
              style="
                background-color:${bgColor};
                padding:0;
                border-radius:6px;
                margin-top:0;
                position:relative;
                height:${heightResourcePx}px;
              "
            >
              <div
                style="
                  font-size:22px;
                  font-weight:bold;
                  margin-bottom:2px;
                  width:8%;
                  position:relative;
                  top:-26px;
                "
              >
                ${arg.resource.title} - ${res.main_equiment_name ?? ""}
              </div>

              <div
                class="resource-bar"
                style="
                  position:relative;
                  top:-26px;
                  height:15px;
                  background:#eeeeeeff;
                  border-radius:20px;
                  overflow:hidden;
                  display:flex;
                  align-items:center;
                "
              >
                <div
                  class="busy"
                  style="
                    width:${busyWidth}%;
                    background:red;
                    height:100%;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                  "
                ></div>

                <b
                  style="
                    position:absolute;
                    top:50%;
                    left:50%;
                    transform:translate(-50%,-50%);
                    font-size:70%;
                    color:#060606ff;
                  "
                >
                  ${efficiency}% - ${formatNumberWithComma(yields)} ${unit}
                </b>
              </div>


              ${authorization ? `
              <div style="display:flex; gap:12px; margin-top:4px; font-size:11px;">
                <label>
                  <input
                    type="checkbox"
                    data-room="${res.code}"
                    data-sheet="sheet_1"
                    ${res.sheet_1 == 1 ? "checked" : ""}
                  /> Ca 1
                </label>

                <label>
                  <input
                    type="checkbox"
                    data-room="${res.code}"
                    data-sheet="sheet_2"
                    ${res.sheet_2 == 1 ? "checked" : ""}
                  /> Ca 2
                </label>

                <label>
                  <input
                    type="checkbox"
                    data-room="${res.code}"
                    data-sheet="sheet_3"
                    ${res.sheet_3 == 1 ? "checked" : ""}
                  /> Ca 3
                </label>

                <label>
                  <input
                    type="checkbox"
                    data-room="${res.code}"
                    data-sheet="sheet_regular"
                    ${res.sheet_regular == 1 ? "checked" : ""}
                  /> HC
                </label>
              </div>
              ` : ""}


            </div>
          `;

            return { html };
          }}

          resourceLabelDidMount={(info) => {
            const handler = (e) => {
              const target = e.target;
              if (
                target.tagName !== "INPUT" ||
                target.type !== "checkbox" ||
                !target.dataset.room
              ) return;

              const room = target.dataset.room;
              const sheet = target.dataset.sheet;
              const checked = target.checked;

              axios.put('/Schedual/change_sheet', {
                room_code: room,
                sheet,
                checked
              })
                .then(res => {
                  const updated = res.data.update;

                  setResources(prev =>
                    (prev || []).map(r =>
                      r.code !== room
                        ? r
                        : { ...r, ...updated }
                    )
                  );

                  Swal.fire({
                    icon: 'success',
                    title: 'Hoàn Thành',
                    timer: 600,
                    showConfirmButton: false,
                  });
                })
                .catch(err => {
                  Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    timer: 1500,
                    showConfirmButton: false,
                  });
                  console.error(err);
                });
            };

            info.el.addEventListener("change", handler);

            // ✅ cleanup để tránh leak
            info.el._sheetHandler = handler;
          }}

          resourceLabelWillUnmount={(info) => {
            if (info.el._sheetHandler) {
              info.el.removeEventListener("change", info.el._sheetHandler);
            }
          }}

          views={{
            resourceTimelineDay: {
              slotDuration: '00:15:00',
              slotMinTime: '00:00:00',
              slotMaxTime: '24:00:00',
              buttonText: 'Ngày',
              titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
            },
            resourceTimelineWeek: {
              slotDuration: { days: 1 },
              slotMinTime: '00:00:00',
              slotMaxTime: '24:00:00',
              buttonText: 'Tuần',
              titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
            },
            resourceTimelineMonth: {
              slotDuration: { days: 1 },
              slotMinTime: '00:00:00',
              slotMaxTime: '24:00:00',
              buttonText: 'Tháng',
              titleFormat: { year: 'numeric', month: 'short' },
            },
            resourceTimelineQuarter: {
              slotDuration: { days: 1 },
              duration: { months: 3 },
              buttonText: 'Quý',
              titleFormat: { year: 'numeric', month: 'short' },
              type: 'resourceTimeline',
            },
            resourceTimelineYear: {
              slotDuration: { days: 1 },
              slotMinTime: '00:00:00',
              slotMaxTime: '24:00:00',
              buttonText: 'Năm',
              titleFormat: { year: 'numeric' }
            },
            resourceTimelineWeek15: { type: 'resourceTimelineWeek', slotDuration: '00:15:00' },
            // snapDuration nhỏ hơn slotDuration để kéo thả tới được giờ lẻ (bước 15p)
            // dù khung lưới hiển thị theo 1h/4h.
            resourceTimelineWeek1h: { type: 'resourceTimelineWeek', slotDuration: '01:00:00', snapDuration: '00:15:00' },
            resourceTimelineWeek4h: { type: 'resourceTimelineWeek', slotDuration: '04:00:00', snapDuration: '00:15:00' },
            resourceTimelineWeek1day: { type: 'resourceTimelineWeek', slotDuration: { days: 1 } },

            resourceTimelineMonth1h: { type: 'resourceTimelineMonth', slotDuration: '01:00:00', snapDuration: '00:15:00' },
            resourceTimelineMonth4h: { type: 'resourceTimelineMonth', slotDuration: '04:00:00', snapDuration: '00:15:00' },
            resourceTimelineMonth1d: { type: 'resourceTimelineMonth', slotDuration: { days: 1 } },

            resourceTimelineQuarter4h: { type: 'resourceTimelineQuarter', slotDuration: '04:00:00', snapDuration: '00:15:00' },
            resourceTimelineQuarter1h: { type: 'resourceTimelineQuarter', slotDuration: '01:00:00', snapDuration: '00:15:00' },
            resourceTimelineQuarter1d: { type: 'resourceTimelineQuarter', slotDuration: { days: 1 } },

            // Khoảng tuỳ chọn (Từ ngày – Đến ngày, tối đa 3 tháng): khoảng truyền qua changeView(view, {start, end})
            resourceTimelineCustom: {
              type: 'resourceTimeline',
              slotDuration: { days: 1 },
              titleFormat: { year: 'numeric', month: 'short', day: 'numeric' },
            },
            resourceTimelineCustom4h: { type: 'resourceTimelineCustom', slotDuration: '04:00:00', snapDuration: '00:15:00' },
            resourceTimelineCustom1h: { type: 'resourceTimelineCustom', slotDuration: '01:00:00', snapDuration: '00:15:00' },
          }}

          customButtons={{

            undoFrontend: {
              text: `Nháp (${undoStack.length})`,

              click: (...args) => fcLatest.current.handleUndoFrontend(...args),
              hint: 'Khôi phục thao tác kéo thả vừa rồi (Ctrl+Z)'
            },

            customNext: {
              text: '⏵',
              click: () => fcLatest.current.handleViewChange(null, 'next'),
              hint: 'Tiến tới 1 khung thời gian'
            },
            customPre: {
              text: '⏴',
              click: () => fcLatest.current.handleViewChange(null, 'prev'),
              hint: 'Lùi về 1 khung thời gian'
            },

            myToday: {
              text: 'Hiện Tại',
              click: () => fcLatest.current.handleViewChange(null, 'today'),
              hint: 'Trờ về ngày hiện tại của khung thời gian đã chọn'
            },

            refreshData: {
              text: '🔄',
              click: () => fcLatest.current.handleSilentRefresh(),
              hint: 'Làm mới dữ liệu lịch (chạy ngầm, giữ nguyên khung xem và vị trí cuộn)'
            },

            customList: {
              text: 'KHSX',
              click: (...args) => fcLatest.current.handleShowList(...args),
              hint: 'Mở kế hoạch chờ sắp lịch'
            },
            toggleFullscreen: {
              text: isFullscreen ? '🡸🡺' : '⛶',
              click: () => setIsFullscreen(v => !v),
              hint: isFullscreen
                ? 'Thoát toàn màn hình (Alt+F hoặc Esc)'
                : 'Xem toàn màn hình - ẩn thanh menu trên và trái (Alt+F)'
            },
            customDay: {
              text: 'Ngày',
              click: () => fcLatest.current.handleViewChange('resourceTimelineDay'),
              hint: 'Thay đổi hiển thị lịch theo khung thời gian 1 ngày'

            },
            customWeek: {
              text: 'Tuần',
              click: () => fcLatest.current.handleViewChange('resourceTimelineWeek'),
              hint: 'Thay đổi hiển thị lịch theo khung thời gian 1 tuần'
            },
            customMonth: {
              text: 'Tháng',
              click: () => fcLatest.current.handleViewChange('resourceTimelineMonth'),
              hint: 'Thay đổi hiển thị lịch theo khung thời gian 1 tháng'
            },
            customQuarter: {
              text: '3 Tháng',
              click: () => fcLatest.current.handleViewChange('resourceTimelineQuarter'),
              hint: 'Thay đổi hiển thị lịch theo khung thời gian 3 tháng'
            },
            customRange: {
              text: 'Khoảng',
              click: () => fcLatest.current.handleCustomRange(),
              hint: 'Chọn khung thời gian tuỳ ý: Từ ngày – Đến ngày (tối đa 3 tháng)'
            },


            noteModal: {
              text: 'ℹ️',
              click: (...args) => fcLatest.current.toggleNoteModal(...args),
              hint: 'Ẩn/ Hiện chú thích màu của lịch'
            },
            hiddenClearning: {
              text: isCleaningHidden ? '👀' : '🙈',
              click: (...args) => fcLatest.current.toggleCleaningEvents(...args),
              hint: 'Ẩn/ Hiện lịch vệ sinh'
            },
            historyToggle: {
              text: showHistoryHover ? '⏳' : '📜',
              click: (...args) => fcLatest.current.toggleHistoryHover(...args),
              hint: 'Bật/Tắt chế độ hiển thị lịch sử thay đổi lịch khi hover chuột vào sự kiện'
            },
            cascadeToggle: {
              text: isCascadeMode ? '⏳' : '🔀',
              click: (...args) => fcLatest.current.toggleCascadeMode(...args),
              hint: 'Bật/Tắt chế độ tịnh tiến tất cả các sự kiện phía sau trên cùng một Phòng sản xuất'
            },

            hiddenTheory: {
              text: '🧭',
              click: (...args) => fcLatest.current.toggleTheoryEvents(...args),
              hint: 'Hiển thị lịch lý thuyết đôi với các lịch đã hoàn thành'
            },


            autoSchedualer: {
              text: '🤖',
              click: (...args) => fcLatest.current.handleAutoSchedualer(...args),
              hint: 'Sắp lịch tự động'
            },
            deleteAllScheduale: {
              text: '🗑️',
              click: (...args) => fcLatest.current.handleDeleteAllScheduale(...args),
              hint: 'Xóa lịch theo CĐ hoặc Line: chọn ngày bắt đầu xóa, chọn chế độ xóa, bấm Lưu'
            },

            changeSchedualer: {
              text: '💾',
              click: (...args) => fcLatest.current.handleSaveChanges(...args),
              hint: 'Lưu thay đổi lịch: sau khi thay đổi lịch bấm 💾 hoặc Ctrl + S để lưu thay đổi'
            },
            unSelect: {
              text: '🚫',
              click: (...args) => fcLatest.current.handleDeleteScheduale(...args),
              hint: 'Xóa lịch được chọn: Chọn các lịch cần xóa, sau đó bấm 🚫'
            },

            searchBox: {
              text: '',
              hint: 'Thay đổi font chữ'
            },
            fontSizeBox: {
              text: '',
              hint: 'Thay đổi font chữ'
            },


            slotDuration: {
              text: 'Slot',
              click: (...args) => fcLatest.current.toggleSlotDuration(...args),
              hint: 'Tháy đổi độ chia thời gian tại khung tuần'
            },

            ShowBadge: {
              text: showRenderBadge ? '❌' : '👁️',
              click: () => setShowRenderBadge(v => !v),
              hint: 'Xem các thông tin thêm như: lý do đổi màu lịch, mã chiến dịch'
            },

            Submit: {
              text: '📤',
              click: (...args) => fcLatest.current.handleSubmit(...args),
              hint: 'Submit Lịch: Sau khi hoàn thành sắp lịch để các bộ phận khác có thể thấy bấm 📤'
            },

            AcceptQuarantine: {
              text: '✅',
              click: (...args) => fcLatest.current.handleAcceptQuanrantine(...args),
              hint: 'Chấp nhận lô quá hạn biệt trữ: Chọn lịch cần chấp nhận sau đó bám nút ✅'
            },

            clearningValidation: {
              text: '🚿',
              click: (...args) => fcLatest.current.handleConfirmClearningValidation(...args),
              hint: 'Xác Định Lịch Thẩm Định Vệ Sinh: Chọn lịch cần xác định sau đó bám nút 🚿'
            },

            Cleaninglevelchange: {
              text: '🆚',
              click: (...args) => fcLatest.current.handleCleaninglevelchange(...args),
              hint: 'Thay đổi cấp vệ sinh: Chọn các lịch cần thay đổi, bấm nút 🆚 hộp thoại chọn cấp vệ sinh xuất hiện, chọn cấp vệ sinh cần thay đổi. Bấm Lưu'
            },

            togglePersonnel: {
              text: showPersonnel ? '👥' : '👥',
              click: () => setShowPersonnel(prev => !prev),
              hint: 'Ẩn/Hiện phân công nhân sự tại từng phòng'
            },

            // autoFixPhaChe: {
            //   text: '🧬',
            //   click: handleAutoFixByPhaChe,
            //   hint: 'Tự Động Sửa Lỗi Đen Theo Pha Chế: Cố định giai đoạn Pha Chế (3 & 4), tự động kéo/đẩy các công đoạn khác để không còn lỗi đen'
            // },

            detailToggle: {
              text: showDetailHover ? '❌' : '🔍',
              click: () => setShowDetailHover(v => !v),
              hint: 'Bật/tắt chế độ hiển thị chi tiết lịch khi di chuột'
            }
          }}

          headerToolbar={{
            left: weighOnly
              // Weighing Scheduler: bỏ tịnh tiến, sắp lịch tự động, xoá hàng loạt, chấp nhận biệt trữ, thẩm định / cấp vệ sinh
              ? 'customPre,myToday,customNext refreshData noteModal hiddenClearning hiddenTheory historyToggle detailToggle changeSchedualer unSelect ShowBadge togglePersonnel'
              : 'customPre,myToday,customNext refreshData noteModal hiddenClearning hiddenTheory cascadeToggle historyToggle detailToggle autoSchedualer deleteAllScheduale changeSchedualer unSelect ShowBadge AcceptQuarantine clearningValidation Cleaninglevelchange togglePersonnel',
            center: 'title',
            right: 'Submit fontSizeBox searchBox slotDuration customDay,customWeek,customMonth,customQuarter,customRange customList toggleFullscreen' //customYear
          }}



          eventDidMount={(info) => {
            // Hàng nhãn treo phía trên bên trái khối, xếp nối nhau để không đè:
            //   loại NL của lịch cân (NL PC / Nang rỗng...) · thị trường + cờ của khối Đóng gói (ĐGSC 7, ĐGTC 10) · "Thu hồi dư phẩm" (mọi công đoạn) · "🧩 thiếu <CĐ>".
            // Là phần tử thật gắn vào khung sự kiện (::before / ::after đã dành cho huy hiệu ⚖ và tick Lead).
            {
              const xp = info.event.extendedProps;
              const hang = [];
              const wk = weighKindClass(info.event);
              if (wk && WEIGH_KIND_LABELS[wk]) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge ' + wk;
                tag.textContent = WEIGH_KIND_LABELS[wk];
                hang.push(tag);
              }
              const mk = xp.market_code;
              if (mk && !xp.is_clearning) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge fc-market-badge';
                // Cờ quốc gia (App\Support\MarketFlag, public/img/flags): DK-FI... ra nhiều cờ; mã không phải quốc gia (Tender, ALDE...) giữ 🌐
                const flags = xp.market_flags || [];
                tag.innerHTML = (flags.length
                  ? flags.map(u => `<img src="${u}" alt="" class="fc-market-flag">`).join('')
                  : '🌐') + `<span>${String(mk).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]))}</span>`;
                tag.title = 'Thị trường: ' + (xp.market_name || mk);
                hang.push(tag);
              }
              // Lô thu hồi dư phẩm (plan_master.excess_pro_return_lot, SchedualController getEvents / thanh phòng đang chạy)
              if (xp.is_return_lot && !xp.is_clearning) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge fc-return-badge';
                tag.textContent = 'Thu hồi dư phẩm';
                tag.title = 'Lô thu hồi dư phẩm';
                hang.push(tag);
              }
              // Thiếu lịch công đoạn liền trước (SchedualController::colorEvent → missing_predecessors, khối tô #0f766e)
              const missing = xp.missing_predecessors;
              if (Array.isArray(missing) && missing.length && !xp.is_clearning) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge fc-missing-badge';
                tag.textContent = '🧩 thiếu ' + missing.join(', ');
                tag.title = 'Thiếu lịch ' + missing.join(', ') + ' (công đoạn trước của lô chưa được xếp lịch)';
                hang.push(tag);
              }
              // ĐGTC Offline (14/12/2026, extendedProps.offline_sp - SchedualController::getEvents): nhãn Offline, và
              // "⚠ Bị đẩy lùi" khi ĐGSC dời trễ làm ĐGTC tự đẩy lùi (stage_plan.secondary_pushed_at) - người sắp lịch xem lại
              const osp = xp.offline_sp;
              if (osp && !xp.is_clearning) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge ' + (osp.pushed_at ? 'fc-sp-pushed-badge' : 'fc-sp-badge');
                tag.textContent = osp.pushed_at ? '⚠ Bị đẩy lùi' : '📦 Offline';
                tag.title = `ĐGTC Offline: ĐGSC ${osp.primary_room_code || ''} xong lúc ${osp.ready ? moment(osp.ready).format('HH:mm DD/MM') : '?'}`
                  + (osp.pushed_at ? `\nTự đẩy lùi lúc ${moment(osp.pushed_at).format('HH:mm DD/MM')} vì ĐGSC dời trễ - kéo thả / sửa để xác nhận lại.` : '');
                hang.push(tag);
              }
              // Thiếu định mức ĐGTC (15/12/2026): ĐGTC Offline đang ở khu chưa có định mức của thành phẩm (offline_sp.no_quota),
              // lô ĐGSC Offline có ĐGTC chưa xếp mà không khu nào có định mức (sp_no_quota = lý do) - SchedualController::getEvents
              if (!xp.is_clearning && (osp?.no_quota || xp.sp_no_quota)) {
                const tag = document.createElement('span');
                tag.className = 'fc-hang-badge fc-sp-noquota-badge';
                tag.textContent = osp?.no_quota ? '⛔ Khu thiếu định mức' : '📦 ĐGTC thiếu định mức';
                tag.title = (osp?.no_quota ? 'Khu ĐGTC này chưa có định mức ĐGTC của thành phẩm - kéo sang khu có định mức' : xp.sp_no_quota)
                  + '\nKhai báo ở Định Mức › Sản Xuất (công đoạn Đóng Gói Thứ Cấp).';
                hang.push(tag);
              }
              if (hang.length) {
                const row = document.createElement('div');
                row.className = 'fc-hang-badges';
                hang.forEach(t => row.appendChild(t));
                info.el.classList.add('fc-hang-kind');
                info.el.appendChild(row);
              }
            }

            // Thanh phòng đang bận: chỉ xem, không chọn / sửa / menu chuột phải
            if (info.event.extendedProps.is_running) return;

            // Xử lý nút sửa nhanh đơn lẻ
            const editBtn = info.el.querySelector('.edit-single-event-btn');
            if (editBtn) {
              editBtn.addEventListener('click', () => {
                // e.stopPropagation(); // FullCalendar's eventClick might still trigger
                fcLatest.current.handleEditEventClick(info.event);
              });
            }

            // gắn data-event-id và data-plan_master_id để truy xuất nhanh
            info.el.setAttribute("data-event-id", info.event.id);
            info.el.setAttribute("data-stage_code", info.event.extendedProps.stage_code);
            info.el.setAttribute("data-plan_master_id", info.event.extendedProps.plan_master_id);

            // cho select evetn => pendingChanges
            const isPending = pendingChanges.some(e => e.id === info.event.id);
            if (isPending) {
              info.el.style.border = '2px dashed orange';
            }

            // Lịch vẽ lại (đổi dữ liệu, đổi bộ lọc...) thì phần tử DOM là mới,
            // phải gắn lại viền vàng cho những lô vẫn đang được chọn.
            if ((selectedEventsRef.current || []).some(ev => String(ev.id) === String(info.event.id))) {
              markEventSelected(info.el);
            }

            info.el.addEventListener('contextmenu', (e) => {
              e.preventDefault();
              // Náº¿u chÆ°a select gÃ¬ thÃ¬ hÃ¬nh nhÆ° event mÃ¬nh click pháº£i dÃ¹ng lÃ m target
              setContextMenuInfo({
                visible: true,
                x: e.clientX,
                y: e.clientY,
                event: info.event
              });
            });

            info.el.addEventListener("dblclick", (e) => {
              e.stopPropagation();
              if (!e.ctrlKey) {
                fcLatest.current.handleEditEventClick(info.event);
                return;
              }

              const currentPm = info.event.extendedProps.plan_master_id;

              setActivePlanMasterIds(prev => {
                const currentSelected = selectedEventsRef.current || [];
                // Nếu đã chọn nhiều sự kiện, lấy ALL plan_master_id từ chúng
                if (currentSelected.length > 0) {
                  const uniquePms = [...new Set(currentSelected.map(ev => ev.plan_master_id))];

                  // Toggle: Nếu mảng hiện tại khớp hoàn toàn với uniquePms của nhóm vừa chọn -> reset
                  const isCurrentGroup = prev.length === uniquePms.length && uniquePms.every(id => prev.includes(id));
                  return isCurrentGroup ? [] : uniquePms;
                }

                // Nếu không có selection, xử lý toggle cho riêng dòng click (tương tự logic cũ)
                if (prev.length === 1 && prev[0] === currentPm) {
                  return [];
                }
                return [currentPm];
              });
            });
          }}

          slotLaneDidMount={(info) => {
            if (info.date < new Date()) {
              info.el.style.backgroundColor = "rgba(0,0,0,0.05)";
            }
          }}

          // Nhãn ngày (00:00) của ngày phân xưởng đi làm dù công ty nghỉ (Ngày Làm Việc Ngoại Lệ)
          slotLabelClassNames={(arg) => {
            const d = arg.date;
            if (!d || d.getHours() !== 0 || d.getMinutes() !== 0) return [];
            return offDayExceptionMap.has(dayjs(d).format('YYYY-MM-DD')) ? ['fc-slot-lam-bu'] : [];
          }}
          slotLabelDidMount={(info) => {
            const d = info.date;
            if (!d || d.getHours() !== 0 || d.getMinutes() !== 0) return;
            const ex = offDayExceptionMap.get(dayjs(d).format('YYYY-MM-DD'));
            if (ex) {
              info.el.title = `Ngày nghỉ công ty — ${production} đi làm${ex.note ? ': ' + ex.note : ''}`;
            }
          }}

          eventContent={EventContent}

        />
      </div>
      <NoteModal show={showNoteModal} setShow={setShowNoteModal} showOverlapLegend />

      {/* <div className="modal-sidebar"> */}
      {authorization && (
        <ModalSidebar
          visible={showSidebar}
          onClose={setShowSidebar}
          waitPlan={plan}
          setPlan={setPlan}
          percentShow={percentShow}
          setPercentShow={setPercentShow}
          selectedRows={selectedRows}
          setSelectedRows={setSelectedRows}
          quota={quota}
          resources={resources}
          type={type}
          production={production}
          lines={lines}
          multiStage={multiStage}
          setMultiStage={setMultiStage}
          excludeMaintenance={true}
        />)}

      {/* Modal / Overlay hiển thị lịch sử */}
      {/* Modal / Dialog hiển thị lịch sử thay đổi */}
      <Dialog
        visible={showHistoryDialog}
        onHide={() => setShowHistoryDialog(false)}
        style={{ width: 'min(1100px, 95vw)', maxHeight: '70vh' }}
        contentStyle={{ maxHeight: '55vh', overflowY: 'auto' }}
        className="history-dialog"
        header={
          <div className="d-flex align-items-center justify-content-between w-100 pr-4">
            <span className="d-flex align-items-center font-bold text-lg text-slate-800">
              <i className="pi pi-history mr-2 text-primary" style={{ fontSize: '1.2rem' }}></i>
              Lịch Sử Thay Đổi Lịch Sản Xuất
            </span>
            {loadingHistory && <i className="pi pi-spin pi-spinner ml-2 text-primary"></i>}
          </div>
        }
        modal={false}
        draggable={true}
        resizable={true}
        keepInViewport={true}
        focusOnShow={false}
        closeOnEscape={true}
      >
        <DataTable
          value={historyData}
          loading={loadingHistory}
          className="history-table p-datatable-sm"
          emptyMessage="Không có dữ liệu lịch sử thay đổi"
          stripedRows
        >
          <Column header="STT" body={(rowData, options) => <span className="font-semibold text-slate-500">{options.rowIndex + 1}</span>} style={{ width: '50px', textAlign: 'center' }} />
          <Column field="version" header="Bản" body={(row, options) => (
            <span className={`version-badge ${options.rowIndex === 0 ? 'version-badge-current' : 'version-badge-old'}`}>
              V{row.version} {options.rowIndex === 0 ? '★' : ''}
            </span>
          )} style={{ width: '110px' }} />
          <Column field="product_name" header="Sản phẩm" style={{ minWidth: '160px' }} />
          <Column field="batch" header="Số lô" style={{ width: '90px' }} />
          <Column field="start" header="Bắt đầu" body={(row) => <span className="text-slate-600 font-medium">{moment(row.start).format('DD/MM/YYYY HH:mm')}</span>} style={{ width: '140px' }} />
          <Column field="end" header="Kết thúc" body={(row) => <span className="text-slate-600 font-medium">{moment(row.end).format('DD/MM/YYYY HH:mm')}</span>} style={{ width: '140px' }} />
          <Column field="schedualed_at" header="Ngày tạo" body={(row) => <span className="text-slate-500">{row.schedualed_at ? moment(row.schedualed_at).format('DD/MM/YYYY HH:mm') : '-'}</span>} style={{ width: '140px' }} />
          <Column field="schedualed_by" header="Người tạo" body={(row) => <span className="font-semibold text-slate-700">{row.schedualed_by || '-'}</span>} style={{ width: '120px' }} />
          <Column field="type_of_change" header="Lý do thay đổi" body={(row) => row.type_of_change ? (
            <span className="change-reason-badge">{row.type_of_change}</span>
          ) : '-'} style={{ minWidth: '150px' }} />
        </DataTable>
      </Dialog>

      {/* Modal hiển thị chi tiết lịch khi hover (Tooltip) */}
      {hoverDetailData && (
        <div
          style={{
            position: 'fixed',
            top: hoverDetailData.y + 15 > window.innerHeight - 250 ? window.innerHeight - 250 : hoverDetailData.y + 15,
            left: hoverDetailData.x + 15 > window.innerWidth - 350 ? hoverDetailData.x - 365 : hoverDetailData.x + 15,
            zIndex: 9999,
            width: '350px',
            backgroundColor: '#ffffff',
            borderRadius: '8px',
            boxShadow: '0 10px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1)',
            padding: '16px',
            border: '1px solid #e2e8f0',
            pointerEvents: 'none'
          }}
        >
          <div className="flex items-center mb-3 pb-2 border-b border-gray-100">
            <i className="pi pi-info-circle mr-2 text-blue-600" style={{ fontSize: '1.2rem' }}></i>
            <span className="font-bold text-slate-800 text-base">Chi Tiết Lịch</span>
          </div>
          <div className="flex flex-col gap-2 text-sm text-slate-700">
            <div><strong className="text-blue-700">Sản phẩm:</strong> {hoverDetailData.props.product_name || hoverDetailData.event.title}</div>
            {(hoverDetailData.props.batch_name || hoverDetailData.props.actual_batch) && (
              <div><strong className="text-blue-700">Lô:</strong> {hoverDetailData.props.actual_batch || hoverDetailData.props.batch_name}</div>
            )}
            <div><strong className="text-blue-700">Thời gian:</strong> {moment(hoverDetailData.event.start).format('DD/MM/YYYY HH:mm')} - {moment(hoverDetailData.event.end).format('DD/MM/YYYY HH:mm')}</div>
            {hoverDetailData.props.status && <div><strong className="text-blue-700">Trạng thái:</strong> {hoverDetailData.props.status}</div>}
            {hoverDetailData.props.campaign_code && <div><strong className="text-blue-700">Mã Chiến dịch:</strong> <span className="text-red-600 font-bold">{hoverDetailData.props.campaign_code}</span></div>}
            {hoverDetailData.props.blister_mold_code && <div><strong className="text-blue-700">Khuôn:</strong> {hoverDetailData.props.blister_mold_code}</div>}
            {(() => {
              // Liệt kê đủ mọi vi phạm của lô: màu nền là vi phạm nặng nhất, các màu còn lại
              // chính là dãy sọc phía sau sự kiện. Nội dung chi tiết nằm ở subtitle bên dưới.
              const bg = (hoverDetailData.event.backgroundColor || '').toLowerCase();
              const stripes = (hoverDetailData.props.violation_colors || []).map(c => (c || '').toLowerCase());
              const colors = [...new Set([bg, ...stripes])].filter(c => ERROR_REASONS[c] || WARNING_REASONS[c]);

              if (!colors.length) return null;

              return (
                <div className="mt-1 pt-2 border-t border-gray-100 flex flex-col gap-1">
                  <strong className="text-blue-700">Vi phạm ({colors.length}):</strong>
                  {colors.map(c => (
                    <div key={c} className="flex items-start gap-2">
                      <span style={{ width: 12, height: 12, marginTop: 3, borderRadius: '50%', flex: 'none', backgroundColor: c.substring(0, 7), border: '1px solid rgba(0,0,0,.2)' }} />
                      <span className={ERROR_REASONS[c] ? 'text-red-600 font-bold' : 'text-amber-600 font-semibold'}>
                        {ERROR_REASONS[c] || WARNING_REASONS[c]}
                        {ERROR_REASONS[c] ? ' — chặn submit' : ''}
                      </span>
                    </div>
                  ))}
                </div>
              );
            })()}
            {hoverDetailData.props.source_warning && <div className="text-orange-600 font-bold mt-1">⚠️ {hoverDetailData.props.source_warning}</div>}
            {hoverDetailData.props.source_reminder && <div className="text-amber-700 font-bold mt-1">🔔 Nhắc nhở: {hoverDetailData.props.source_reminder}</div>}
            {hoverDetailData.props.subtitle && <div className="text-amber-600 font-semibold mt-1 whitespace-pre-line">{hoverDetailData.props.subtitle}</div>}
          </div>
        </div>
      )}


      {/* Selecto cho phép quét chọn nhiều .fc-event */}
      {authorization && (
        <Selecto
          ref={selectoRef}
          // ✅ Khu vực cho phép kéo chọn
          container=".calendar-wrapper"
          // ✅ Các phần tử có thể được chọn (Bỏ qua sự kiện nền và ngày nghỉ)
          selectableTargets={SELECTO_TARGETS}
          // ✅ Phải giữ Shift mới kích hoạt (nếu không thì FullCalendar drag event)
          onDragStart={(e) => {
            if (!e.inputEvent.shiftKey) e.stop();
          }}
          selectByClick={false}
          selectFromInside={true}
          toggleContinueSelect={SELECTO_TOGGLE_KEYS}
          hitRate={0} // Changed to 0 so selection is instant upon touching

          // 🎯 Cập nhật viền ngay lập tức trong quá trình kéo
          onSelect={(e) => {
            e.added.forEach((el) => {
              if (el.classList.contains('fc-bg-event') || el.classList.contains('fc-ngay-nghi')) return;
              markEventSelected(el);
            });
            e.removed.forEach((el) => {
              unmarkEventSelected(el);
            });
          }}

          // 🎯 Khi kết thúc kéo chọn
          onSelectEnd={(e) => {
            // 🔹 Nếu kéo ra vùng trống => bỏ chọn hết
            if (e.selected.length === 0) {
              clearAllEventSelection();
              setSelectedEvents([]);
              selectedEventsRef.current = [];
              return;
            }

            const finalSelected = e.selected
              .filter(el => !el.classList.contains('fc-bg-event') && !el.classList.contains('fc-ngay-nghi'))
              .map((el) => ({
                id: el.getAttribute("data-event-id"),
                stage_code: el.getAttribute("data-stage_code"),
                plan_master_id: el.getAttribute("data-plan_master_id"),
              })).filter(item => item.id); // Đảm bảo có id hợp lệ

            setSelectedEvents(finalSelected);
            selectedEventsRef.current = finalSelected;
          }}
        />
      )}

      {contextMenuInfo.visible && (
        <div
          style={{
            position: 'fixed',
            top: contextMenuInfo.y,
            left: contextMenuInfo.x,
            zIndex: 9999,
            background: 'white',
            border: '1px solid #ccc',
            boxShadow: '0 2px 5px rgba(0,0,0,0.2)',
            padding: '5px',
            borderRadius: '4px'
          }}
          onMouseLeave={() => setContextMenuInfo({ ...contextMenuInfo, visible: false })}
        >
          <div
            style={{ padding: '8px 12px', cursor: 'pointer', whiteSpace: 'nowrap' }}
            onClick={(e) => {
              e.stopPropagation();
              handleSmartRippleShift(contextMenuInfo.event);
              setContextMenuInfo({ ...contextMenuInfo, visible: false });
            }}
            onMouseEnter={(e) => e.target.style.background = '#f0f0f0'}
            onMouseLeave={(e) => e.target.style.background = 'white'}
          >
            Tự động điều chỉnh lỗi đen
          </div>

          {/* <div
            style={{ padding: '8px 12px', cursor: 'pointer', whiteSpace: 'nowrap', borderTop: '1px solid #eee' }}
            onClick={(e) => {
              e.stopPropagation();
              handleFixAllWeighingViolations(contextMenuInfo.event);
              setContextMenuInfo({ ...contextMenuInfo, visible: false });
            }}
            onMouseEnter={(e) => e.target.style.background = '#f0f0f0'}
            onMouseLeave={(e) => e.target.style.background = 'white'}
          >
            Sửa lỗi đen công đoạn Cân
          </div> */}

          <div
            style={{ padding: '8px 12px', cursor: 'pointer', whiteSpace: 'nowrap', borderTop: '1px solid #eee' }}
            onClick={(e) => {
              e.stopPropagation();
              handlePreviewChain(contextMenuInfo.event);
              setContextMenuInfo({ ...contextMenuInfo, visible: false });
            }}
            onMouseEnter={(e) => e.target.style.background = '#f0f0f0'}
            onMouseLeave={(e) => e.target.style.background = 'white'}
          >
            Xem trước chuỗi
          </div>

          {canReroute && (
            <div
              style={{ padding: '8px 12px', cursor: 'pointer', whiteSpace: 'nowrap', borderTop: '1px solid #eee' }}
              onClick={(e) => {
                e.stopPropagation();
                handleShowRerouteLog(contextMenuInfo.event);
                setContextMenuInfo({ ...contextMenuInfo, visible: false });
              }}
              onMouseEnter={(e) => e.target.style.background = '#f0f0f0'}
              onMouseLeave={(e) => e.target.style.background = 'white'}
            >
              Lịch sử tịnh tuyến
            </div>
          )}
        </div>
      )}

    </div>


  );
};

export default ScheduleTest;











