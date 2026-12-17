<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    /**
     * HÀM GỬI THÔNG BÁO DÙNG CHUNG TRONG TOÀN PROJECT
     * $message: Nội dung
     * $activityType: Loại hoạt động (Tạo mới, Phê duyệt, Hủy...)
     * $referenceId: ID liên quan (ví dụ plan_id)
     * $targetUserIds: Mảng ID người nhận cụ thể (ví dụ [1, 2, 5])
     * $targetUserGroups: Mảng nhóm người nhận (ví dụ ['Admin', 'QC'])
     */
    public static function sendNotification($message, $activityType = 'Thông báo', $referenceId = null, $targetUserIds = 'all', $targetUserGroups = [], $url = null, $modalContentExtend = null, $forceSystemSender = false)
    {
        $senderId = $forceSystemSender ? 0 : (session('user')['userId'] ?? 0);

        // 1. Tạo bản ghi thông báo chính
        $notificationId = DB::table('notifications')->insertGetId([
            'sender_id' => $senderId,
            'activity_type' => $activityType,
            'message' => $message,
            'reference_id' => $referenceId,
            'url' => $url,
            'modal_content_extend' => is_array($modalContentExtend) ? json_encode($modalContentExtend) : $modalContentExtend,
            'created_at' => now(),
        ]);

        // 2. Thu thập tất cả người nhận
        if ($targetUserIds === 'all') {
            $allRecipientIds = DB::table('user_management')->where('isActive', 1)->pluck('id')->toArray();
        } else {
            $allRecipientIds = is_array($targetUserIds) ? $targetUserIds : [$targetUserIds];
        }

        // Nếu có truyền nhóm, lấy tất cả ID của những người thuộc nhóm đó
        if (!empty($targetUserGroups)) {
            $targetUserGroups = is_array($targetUserGroups) ? $targetUserGroups : [$targetUserGroups];
            $groupIds = DB::table('user_management')
                ->where(fn ($q) => \App\Support\UserRoles::whereUserHasRole($q, $targetUserGroups))
                ->where('isActive', 1)
                ->pluck('id')
                ->toArray();
            $allRecipientIds = array_merge($allRecipientIds, $groupIds);
        }

        // 3. Loại bỏ ID trùng lặp và ID người gửi
        $allRecipientIds = array_unique($allRecipientIds);
        $allRecipientIds = array_filter($allRecipientIds, function ($id) use ($senderId) {
            return $id != $senderId && !is_null($id) && $id !== '';
        });

        // 4. Lưu vào bảng recipients
        $dataInsert = [];
        foreach ($allRecipientIds as $userId) {
            $dataInsert[] = [
                'notification_id' => $notificationId,
                'user_id' => $userId,
                'is_read' => 0,
            ];
        }

        if (!empty($dataInsert)) {
            DB::table('notification_recipients')->insert($dataInsert);
        }

        return $notificationId;
    }

    /**
     * Lấy danh sách thông báo của người dùng hiện tại (cho giao diện chuông)
     */
    public function list(Request $request)
    {
        $userId = session('user')['userId'];

        // ?unread=1: bảng thẻ thông báo ở trang Home — chỉ thông báo chưa đọc
        // (tối đa 200 thẻ) + tổng số chưa đọc thật, không bị giới hạn 20 như chuông.
        if ($request->boolean('unread')) {
            $base = $this->baseQuery($userId)->where('nr.is_read', 0);
            $total = (clone $base)->count();
            $items = $base->orderBy('n.created_at', 'desc')->orderBy('n.id', 'desc')->limit(200)->get();

            return response()->json(['total' => $total, 'items' => $items]);
        }

        // Lịch sử (chuông bên phải): mặc định 20 dòng; "Xem thêm thông báo cũ hơn"
        // tăng ?limit= thêm 20 mỗi lần (tối đa 500) để lần làm mới 60 giây giữ nguyên số dòng đã mở.
        $limit = min(500, max(20, (int) $request->query('limit', 20)));
        $notifications = $this->baseQuery($userId)
            ->orderBy('n.created_at', 'desc')
            ->orderBy('n.id', 'desc')
            ->limit($limit)
            ->get();

        return response()->json($notifications);
    }

    private function baseQuery($userId)
    {
        return DB::table('notification_recipients as nr')
            ->join('notifications as n', 'nr.notification_id', '=', 'n.id')
            ->leftJoin('user_management as u', 'n.sender_id', '=', 'u.id')
            ->where('nr.user_id', $userId)
            ->select(
                'n.*',
                DB::raw('COALESCE(u.fullName, "Hệ thống PMS") as sender_name'),
                'nr.is_read',
                'nr.read_at'
            );
    }

    /**
     * Đánh dấu nhiều thông báo đã đọc (nút "Đã xem tất cả" trên bảng thẻ ở Home).
     * notification_ids rỗng = mọi thông báo chưa đọc của người dùng.
     */
    public function markAllAsRead(Request $request)
    {
        $userId = session('user')['userId'];
        $ids = array_filter(array_map('intval', (array) $request->input('notification_ids', [])));

        $q = DB::table('notification_recipients')
            ->where('user_id', $userId)
            ->where('is_read', 0);
        if (!empty($ids)) {
            $q->whereIn('notification_id', $ids);
        }
        $count = $q->update(['is_read' => 1, 'read_at' => now()]);

        return response()->json(['success' => true, 'count' => $count]);
    }

    /**
     * Đánh dấu thông báo đã đọc
     */
    public function markAsRead(Request $request)
    {
        $userId = session('user')['userId'];

        DB::table('notification_recipients')
            ->where('notification_id', $request->notification_id)
            ->where('user_id', $userId)
            ->update([
                'is_read' => 1,
                'read_at' => now(),
            ]);

        return response()->json(['success' => true]);
    }
}
