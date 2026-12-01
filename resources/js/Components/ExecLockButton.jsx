import React, { useEffect, useState } from 'react';
import axios from 'axios';
import Swal from 'sweetalert2';
import { useHotkeys } from 'react-hotkeys-hook';

/**
 * Nút Khóa / Mở khóa TTSX trên thanh trên cùng của Gantt (phím tắt Ctrl + L).
 * Khóa thực thi sản xuất thủ công: chặn Nhận / Trả phòng (trang Thực Thi / Ghi Nhận Sản Xuất) của phân xưởng trong lúc
 * sắp lịch thủ công, tránh tịnh tuyến lịch lúc Trả phòng xung đột. Lưu ở scheduling_locks (tự mở khi không sắp lịch thêm 10 phút).
 * Weighing Scheduler: khóa chỉ áp cho các phòng cân (room.stage_code 1, 2) của phân xưởng.
 */
const ExecLockButton = () => {
  const [execLock, setExecLock] = useState(null);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    const load = () => axios.get('/Schedual/executionLock').then(res => setExecLock(res.data)).catch(() => setExecLock(null));
    load();
    // Khóa có thể tự mở (không hoạt động) hoặc do người khác bật / tắt: cập nhật lại mỗi phút
    const timer = setInterval(load, 60000);
    return () => clearInterval(timer);
  }, []);

  // Gantt báo server vừa tự bật khóa (người sắp lịch quên khóa mà sửa lịch thủ công)
  useEffect(() => {
    const onChange = e => setExecLock(e.detail);
    window.addEventListener('execLockChanged', onChange);
    return () => window.removeEventListener('execLockChanged', onChange);
  }, []);

  const weigh = execLock?.scope === 'weigh';

  const save = (lock) => {
    setSaving(true);
    axios.put('/Schedual/executionLock', { locked: lock ? 1 : 0 })
      .then(res => {
        setExecLock(res.data);
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', titleText: res.data.message, timer: 3000, showConfirmButton: false });
      })
      .catch(err => { Swal.fire({ icon: 'warning', title: 'Không thực hiện được', text: err.response?.data?.message || 'Có lỗi xảy ra' }); })
      .finally(() => setSaving(false));
  };

  // Bấm nút: hỏi xác nhận trước
  const handleToggle = () => {
    if (!execLock || saving) return;
    const lock = !execLock.locked;
    const scope = weigh ? 'các <b>phòng cân</b> của phân xưởng' : 'của phân xưởng';
    Swal.fire({
      icon: 'question',
      title: lock ? 'Khóa thực thi sản xuất?' : 'Mở khóa thực thi sản xuất?',
      html: lock
        ? `Tạm dừng <b>Nhận phòng / Trả phòng</b> ở trang Thực Thi Sản Xuất và Nhận – Trả Phòng ${scope} trong lúc bạn sắp lịch thủ công, để tịnh tuyến lịch không xung đột.<br><small>Nếu quên tắt: tự mở khi không còn thao tác sắp lịch thủ công trong 10 phút.</small>`
        : 'Cho phép Nhận phòng / Trả phòng trở lại.',
      showCancelButton: true,
      confirmButtonText: lock ? 'Khóa' : 'Mở khóa',
      cancelButtonText: 'Hủy',
      confirmButtonColor: lock ? '#dc2626' : '#16a34a',
    }).then(r => {
      if (r.isConfirmed) save(lock);
    });
  };

  // Ctrl + L: khóa / mở khóa ngay, không hỏi xác nhận (thông báo kết quả ở góc màn hình).
  // preventDefault luôn chạy (kể cả khi đang gõ trong ô nhập): Ctrl + L mặc định của trình duyệt là nhảy lên thanh địa chỉ.
  // Đang mở hộp thoại thì bỏ qua để không đè mất hộp thoại đó (toast góc màn hình không tính).
  useHotkeys('ctrl+l', (e) => {
    e.preventDefault();
    if (e.repeat || document.querySelector('.swal2-modal, .modal-backdrop')) return;
    if (execLock && !saving) save(!execLock.locked);
  },
    { enableOnFormTags: true, enableOnContentEditable: true }
  );

  if (!execLock) return null;

  const suffix = weigh ? ' cân' : '';
  const rooms = weigh ? ' các phòng cân' : '';

  return (
    <div
      className={`flex align-items-center gap-2 px-3 py-1 border-round-2xl shadow-1 border-1 cursor-pointer ${execLock.locked
        ? 'bg-red-100 text-red-800 border-red-300'
        : 'bg-gray-100 text-gray-800 border-gray-300'}`}
      onClick={handleToggle}
      title={execLock.locked
        ? `Đang khóa Nhận / Trả phòng${rooms} (bởi ${execLock.locked_by || '?'} lúc ${execLock.locked_at}, tự mở lúc ${execLock.expires_at} nếu không sắp lịch thêm). Bấm, hoặc Ctrl + L (không hỏi lại), để mở khóa`
        : `Khóa Nhận / Trả phòng${rooms} ở trang Thực Thi Sản Xuất trong lúc sắp lịch thủ công (Ctrl + L: khóa ngay, không hỏi lại)`}
      style={{ cursor: 'pointer', userSelect: 'none', whiteSpace: 'nowrap', alignSelf: 'center' }}
    >
      <i className={`fas ${saving ? 'fa-spinner fa-spin' : (execLock.locked ? 'fa-lock' : 'fa-lock-open')}`}></i>
      <span className="font-bold text-sm">{execLock.locked ? 'Đang khóa TTSX' : 'Khóa TTSX'}{suffix}</span>
    </div>
  );
};

export default ExecLockButton;
