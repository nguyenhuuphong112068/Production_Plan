{{-- Liên kết ĐGSC (7) → ĐGTC (10): chọn các khu ĐGTC nhận hàng từ một phòng ĐGSC (09/12/2026) --}}
<div class="modal fade" id="packLinkModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <form action="{{ route('pages.materData.room.packagingLinks') }}" method="POST">
      @csrf
      <input type="hidden" name="source_room_id" value="">

      <div class="modal-content">
        <div class="modal-header">
          <a href="{{ route('pages.general.home') }}">
            <img src="{{ asset('img/iconstella.svg') }}" style="opacity: 0.8; max-width:45px;">
          </a>
          <h4 class="modal-title w-100 text-center" style="color: #CDC717">Liên Kết ĐGSC → ĐGTC</h4>
          <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <p class="mb-2">Phòng ĐGSC: <b class="pack-link-source"></b></p>
          <p class="text-muted small mb-3">Tick các khu ĐGTC nhận hàng từ phòng này. Một phòng có thể đi nhiều khu,
            một khu có thể nhận từ nhiều phòng. Bỏ tick hết = xoá liên kết.</p>

          {{-- Hình thức chuyển sang ĐGTC: sắp lịch thủ công và tự động dùng để đặt giờ ĐGTC (App\Support\PackagingFlow) --}}
          <div class="border rounded p-2 mb-3">
            <label class="font-weight-bold mb-1 d-block">Hình thức chuyển sang ĐGTC</label>
            <div class="custom-control custom-radio">
              <input type="radio" class="custom-control-input" id="pack_mode_online" name="secondary_online" value="1">
              <label class="custom-control-label" for="pack_mode_online">
                <b>Online</b> - ĐGSC và ĐGTC chạy song song (ĐGTC bắt đầu cùng lúc ĐGSC)
              </label>
            </div>
            <div class="custom-control custom-radio">
              <input type="radio" class="custom-control-input" id="pack_mode_offline" name="secondary_online" value="0">
              <label class="custom-control-label" for="pack_mode_offline">
                <b>Offline</b> - ĐGSC chạy xong mới chuyển ra khu ĐGTC đóng (ĐGTC bắt đầu sau khi ĐGSC kết thúc)
              </label>
            </div>
          </div>

          @if ($dgtcRooms->isEmpty())
            <div class="alert alert-warning mb-0">
              Phân xưởng chưa có phòng công đoạn <b>ĐGTC</b> đang hoạt động. Thêm phòng với Công Đoạn = ĐGTC trước.
            </div>
          @else
            <div class="row">
              @foreach ($dgtcRooms as $t)
                <div class="col-md-4 col-sm-6">
                  <div class="custom-control custom-checkbox mb-1">
                    <input type="checkbox" class="custom-control-input" id="pack_t_{{ $t->id }}"
                      name="target_room_ids[]" value="{{ $t->id }}">
                    <label class="custom-control-label" for="pack_t_{{ $t->id }}">
                      <b>{{ $t->code }}</b> - {{ $t->name }}
                    </label>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
          @if ($dgtcRooms->isNotEmpty())
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Lưu</button>
          @endif
        </div>
      </div>
    </form>
  </div>
</div>
