<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SwitchProductionController extends Controller
{
    public function switchProduction(Request $request)
    {


        $production = DB::table('production')->where('code', $request->production_code ?? "PXV1")->first();
        if (! $production) {
            return redirect()->back()->with('error', 'Không tìm thấy phân xưởng ' . $request->production_code);
        }

        $user = $request->session()->get('user', []);

        // Session đăng nhập qua luồng Đổi mật khẩu từng thiếu group_name -> lấy lại từ CSDL
        if (! array_key_exists('group_name', $user) && ! empty($user['userId'])) {
            $user['group_name'] = DB::table('user_management')->where('id', $user['userId'])->value('groupName');
        }

        // Giữ nguyên mọi khoá khác của session, chỉ đổi phân xưởng
        $request->session()->put('user', array_merge($user, [
            'group_name'      => $user['group_name'] ?? null,
            'production_code' => $production->code,
            'production_name' => $production->name,
        ]));

        session()->put(['title' => 'KẾ HOẠCH SẢN XUẤT']);
        // Nếu có redirect URL thì quay lại đó
        if ($request->has('redirect')) {
            return redirect($request->redirect);
        }
        return view('pages.general.home');
    }
}
