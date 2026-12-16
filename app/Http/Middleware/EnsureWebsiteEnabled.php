<?php

namespace App\Http\Middleware;

use App\Models\PengaturanChatbot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use TeleportLegacy\Helpers\WebsiteHelper;
use TeleportLegacy\Helpers\WhatsAppHelper;

/**
 * Middleware: Pengecekan Mode Maintenance Website (`website.enabled`)
 * Kegunaan: Mengalihkan pengunjung publik ke tampilan Maintenance jika opsi website dinonaktifkan oleh Admin.
 */
class EnsureWebsiteEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! WebsiteHelper::isEnabled()) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('api.php')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Website sedang maintenance.',
                    'data' => null,
                ], 503);
            }

            $wa = PengaturanChatbot::query()
                ->where('kunci_pengaturan', 'company_whatsapp')
                ->value('nilai_pengaturan') ?: '085155183049';

            return response()->view('maintenance', [
                'whatsappUrl' => WhatsAppHelper::toWaMeUrl($wa),
                'whatsappDisplay' => $wa,
                'whatsappMessage' => rawurlencode('Halo Teleport, saya butuh bantuan saat website sedang maintenance.'),
            ], 503);
        }

        return $next($request);
    }
}
