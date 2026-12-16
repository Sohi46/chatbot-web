<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderPemasangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use TeleportLegacy\Helpers\OrderExcelExport;
use TeleportLegacy\Services\LayananOrderPemasangan;

/**
 * Menu: Order Pemasangan (`/admin/orders`)
 * Kegunaan: Kelola pesanan internet masuk, ubah status order (PROSES/SELESAI/BATAL), export Excel, dan lihat foto KTP pelanggan.
 */
class OrderAdminController extends Controller
{
    public function index()
    {
        $orders = OrderPemasangan::query()
            ->orderByDesc('order_pemasangan_id')
            ->paginate(30);

        return view('admin.orders.index', compact('orders'));
    }

    public function show(int $id)
    {
        $order = OrderPemasangan::query()->findOrFail($id);
        $service = new LayananOrderPemasangan();
        $reportText = $service->buildReport($order->toArray());

        return view('admin.orders.show', compact('order', 'reportText'));
    }

    public function update(Request $request, int $id)
    {
        $order = OrderPemasangan::query()->findOrFail($id);

        $data = $request->validate([
            'tanggal_masuk' => ['required', 'date'],
            'nama_customer' => ['required', 'string', 'max:80'],
            'alamat_pemasangan' => ['required', 'string', 'max:2000'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:80'],
            'link_maps' => ['nullable', 'string', 'max:255'],
            'status_order' => ['required', 'in:PROSES,CONFIRMED,TERPASANG,BATAL'],
            'sales_marketing' => ['nullable', 'string', 'max:60'],
            'catatan' => ['nullable', 'string'],
            'bts_pop' => ['nullable', 'string', 'max:50'],
            'id_pel' => ['nullable', 'string', 'max:30'],
            'tipe_service' => ['nullable', 'string', 'max:30'],
            'user_pppoe' => ['nullable', 'string', 'max:50'],
            'password_pppoe' => ['nullable', 'string', 'max:50'],
            'nama_ap' => ['nullable', 'string', 'max:50'],
            'mode_ap' => ['nullable', 'string', 'max:30'],
            'ssid' => ['nullable', 'string', 'max:32'],
            'freq_bts' => ['nullable', 'string', 'max:15'],
            'scan_list' => ['nullable', 'string', 'max:30'],
            'ip_pelanggan' => ['nullable', 'string', 'max:20'],
            'ip_gateway' => ['nullable', 'string', 'max:20'],
            'netmask' => ['nullable', 'string', 'max:20'],
            'freq_cpe' => ['nullable', 'string', 'max:15'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $fotoKtp = $order->foto_ktp;
        if ($request->hasFile('foto_ktp')) {
            if ($fotoKtp && Storage::disk('local')->exists($fotoKtp)) {
                Storage::disk('local')->delete($fotoKtp);
            }
            $fotoKtp = $request->file('foto_ktp')->store('order_ktp', 'local');
        }

        $order->update([
            ...collect($data)->except('foto_ktp')->all(),
            'email' => $data['email'] ?: null,
            'foto_ktp' => $fotoKtp,
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        $service = new LayananOrderPemasangan();
        $order->refresh();
        $order->update([
            'report_order' => $service->buildReport($order->toArray()),
        ]);

        return redirect()->route('admin.orders.show', $id)->with('success', 'Order diperbarui.');
    }

    public function updateQuick(Request $request, int $id)
    {
        $order = OrderPemasangan::query()->findOrFail($id);
        $data = $request->validate([
            'status_order' => ['required', 'in:PROSES,CONFIRMED,TERPASANG,BATAL'],
            'sales_marketing' => ['nullable', 'string', 'max:100'],
        ]);

        $order->update([
            ...$data,
            'administrator_id' => Auth::guard('admin')->id(),
        ]);

        return redirect()
            ->route('admin.orders.index', ['page' => $request->input('p', 1)])
            ->with('success', 'Order diperbarui.');
    }

    public function export()
    {
        $filename = 'DATA_ORDER_SALES_TDP_'.date('Y-m-d_His').'.xlsx';
        OrderExcelExport::download($filename, new LayananOrderPemasangan());
    }

    public function ktp(int $id)
    {
        $order = OrderPemasangan::query()->findOrFail($id);
        if (! $order->foto_ktp) {
            abort(404);
        }

        if (Storage::disk('local')->exists($order->foto_ktp)) {
            return Storage::disk('local')->response($order->foto_ktp);
        }

        $legacyPath = base_path('storage/uploads/'.$order->foto_ktp);
        if (is_file($legacyPath)) {
            return response()->file($legacyPath);
        }

        abort(404);
    }

    public function destroy(int $id)
    {
        $order = OrderPemasangan::query()->findOrFail($id);

        if ($order->foto_ktp && Storage::disk('local')->exists($order->foto_ktp)) {
            Storage::disk('local')->delete($order->foto_ktp);
        }

        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order berhasil dihapus.');
    }
}
